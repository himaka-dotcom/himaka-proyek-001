<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\StorePaperTypeRequest;
use App\Http\Requests\UpdatePaperTypeRequest;
use App\Http\Requests\UpdatePaperTypesBatchRequest;
use App\Http\Requests\UpdateProductImageRequest;
use App\Models\PaperType;
use App\Services\StockAdmin;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class StokController extends Controller
{
    public function index(StockAdmin $stock): View
    {
        return view('admin.stok.index', $stock->overview());
    }

    public function store(StorePaperTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = null;

        if ($request->file('image') !== null) {
            $imagePath = $request->file('image')->store('products', 'public');

            if ($imagePath === false) {
                throw new RuntimeException('Gambar produk gagal disimpan.');
            }
        }

        try {
            $paperType = PaperType::query()->create([
                'name' => $data['name'],
                'course' => $data['course'],
                'specification' => $data['specification'] ?? null,
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'unit' => $data['unit'],
                'stock' => 0,
                'min_stock' => 0,
                'image_path' => $imagePath,
                'is_active' => true,
            ]);
        } catch (Throwable $e) {
            if (is_string($imagePath) && $imagePath !== '') {
                Storage::disk('public')->delete($imagePath);
            }

            throw $e;
        }

        return back()->with('status', "Produk {$paperType->name} ditambahkan.");
    }

    public function destroy(PaperType $paperType): RedirectResponse
    {
        $paperTypeId = $paperType->getKey();

        try {
            $result = DB::transaction(function () use ($paperTypeId): array {
                $fresh = PaperType::query()->lockForUpdate()->findOrFail($paperTypeId);

                if ($fresh->code === 'PKT-A01') {
                    return ['error' => 'Produk PKT-A01 masih dipakai checkout. Nonaktifkan produk.'];
                }

                if ($fresh->orderItems()->exists()) {
                    return ['error' => 'Produk tidak dapat dihapus karena memiliki riwayat pesanan. Nonaktifkan produk.'];
                }

                if ($fresh->stockMovements()->exists()) {
                    return ['error' => 'Produk tidak dapat dihapus karena memiliki riwayat mutasi stok. Nonaktifkan produk.'];
                }

                if ((int) $fresh->stock !== 0) {
                    return ['error' => 'Stok produk masih tersisa. Nonaktifkan produk.'];
                }

                $name = $fresh->name;
                $imagePath = $fresh->image_path;
                $imagePathToDelete = is_string($imagePath)
                    && $imagePath !== ''
                    && $this->isProductImagePath($imagePath)
                        ? $imagePath
                        : null;

                $fresh->delete();

                if ($imagePathToDelete !== null
                    && PaperType::query()->where('image_path', $imagePathToDelete)->exists()) {
                    $imagePathToDelete = null;
                }

                return [
                    'name' => $name,
                    'image_path' => $imagePathToDelete,
                ];
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

            if (! in_array($sqlState, ['23000', '23503'], true)) {
                throw $e;
            }

            return back()->withErrors([
                'paper_type' => 'Produk tidak dapat dihapus karena mulai memiliki riwayat. Nonaktifkan produk.',
            ]);
        }

        if (isset($result['error'])) {
            return back()->withErrors(['paper_type' => $result['error']]);
        }

        $imagePath = $result['image_path'] ?? null;

        if (is_string($imagePath) && $imagePath !== '') {
            try {
                if (! Storage::disk('public')->delete($imagePath)) {
                    Log::warning('Gambar produk tidak dapat dihapus.', ['path' => $imagePath]);
                }
            } catch (Throwable $e) {
                Log::warning('Gambar produk tidak dapat dihapus.', [
                    'path' => $imagePath,
                    'exception' => $e,
                ]);
            }
        }

        return back()->with('status', "Produk {$result['name']} dihapus.");
    }

    public function updatePaperType(UpdatePaperTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $paperType = PaperType::query()->findOrFail($data['paper_type_id']);

        $paperType->update([
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', "Harga dan status {$paperType->name} diperbarui.");
    }

    public function updateBatch(UpdatePaperTypesBatchRequest $request, StockAdmin $stock): RedirectResponse
    {
        $data = $request->validated();
        $rows = $data['rows'];
        $note = $data['stock_note'] ?? null;
        $user = $request->user();
        $ids = collect($rows)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $newImages = [];
        $oldImages = [];

        try {
            DB::transaction(function () use ($rows, $ids, $request, $stock, $note, $user, &$newImages, &$oldImages) {
                // Urut id: semua request mengunci baris dengan urutan sama (anti deadlock).
                $paperTypes = PaperType::query()
                    ->lockForUpdate()
                    ->whereIn('id', $ids)
                    ->orderBy('id')
                    ->get()
                    ->keyBy('id');

                foreach ($rows as $index => $row) {
                    $paperType = $paperTypes->get((int) $row['id']);

                    if ($paperType === null) {
                        continue;
                    }

                    $imagePath = $paperType->image_path;

                    if ($request->hasFile("rows.{$index}.image")) {
                        $stored = $request->file("rows.{$index}.image")->store('products', 'public');

                        if ($stored === false || $stored === '') {
                            throw new RuntimeException('Gambar produk gagal disimpan.');
                        }

                        $newImages[] = $stored;

                        if (is_string($imagePath) && $imagePath !== '') {
                            $oldImages[] = $imagePath;
                        }

                        $imagePath = $stored;
                    }

                    $paperType->update([
                        'name' => $row['name'],
                        'course' => $row['course'],
                        'specification' => $row['specification'] ?? null,
                        'description' => array_key_exists('description', $row) ? $row['description'] : $paperType->description,
                        'price' => $row['price'],
                        'unit' => $row['unit'],
                        'is_active' => (bool) $row['is_active'],
                        'image_path' => $imagePath,
                    ]);

                    // Stok hanya disentuh kalau admin benar-benar mengubahnya dari nilai saat halaman dimuat;
                    // snapshot mencegah simpan harga menimpa stok yang berubah oleh pesanan lain.
                    $submittedStock = (int) $row['stock'];
                    $stockBefore = (int) $row['stock_before'];
                    $currentStock = (int) $paperType->stock;

                    if ($submittedStock !== $stockBefore) {
                        if ($stockBefore !== $currentStock) {
                            throw ValidationException::withMessages([
                                "rows.{$index}.stock" => "Stok {$paperType->name} sudah berubah sejak halaman dimuat ({$currentStock} unit). Muat ulang halaman sebelum menyimpan.",
                            ]);
                        }

                        $stock->adjust($paperType, StockMovementType::Adjustment, $submittedStock, $note, $user);
                    }
                }
            });
        } catch (Throwable $e) {
            foreach ($newImages as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        foreach (array_unique($oldImages) as $path) {
            if (! $this->isProductImagePath($path)) {
                continue;
            }

            try {
                if (! Storage::disk('public')->delete($path)) {
                    Log::warning('Gambar produk tidak dapat dihapus.', ['path' => $path]);
                }
            } catch (Throwable $e) {
                Log::warning('Gambar produk tidak dapat dihapus.', [
                    'path' => $path,
                    'exception' => $e,
                ]);
            }
        }

        return back()->with('status', 'Perubahan stok disimpan.');
    }

    public function updateImage(UpdateProductImageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $paperType = PaperType::query()->findOrFail($data['paper_type_id']);
        $oldPath = $paperType->image_path;
        $image = $request->file('image');
        $newPath = $image === null ? false : $image->store('products', 'public');

        if ($newPath === false || $newPath === '') {
            throw new RuntimeException('Gambar produk gagal disimpan.');
        }

        try {
            $paperType->update(['image_path' => $newPath]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPath);

            throw $e;
        }

        if (
            is_string($oldPath)
            && $oldPath !== ''
            && $oldPath !== $newPath
            && $this->isProductImagePath($oldPath)
        ) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('status', "Gambar {$paperType->name} diperbarui.");
    }

    private function isProductImagePath(string $path): bool
    {
        return str_starts_with($path, 'products/')
            && ! str_contains($path, '..')
            && ! str_contains($path, "\0");
    }

    public function adjust(AdjustStockRequest $request, StockAdmin $stock): RedirectResponse
    {
        $data = $request->validated();
        $paperType = PaperType::query()->findOrFail($data['paper_type_id']);

        $stock->adjust(
            $paperType,
            $data['type'] === 'opname' ? StockMovementType::Adjustment : StockMovementType::In,
            (int) $data['amount'],
            $data['note'] ?? null,
            $request->user(),
        );

        return back()->with('status', "Stok {$paperType->name} diperbarui.");
    }
}

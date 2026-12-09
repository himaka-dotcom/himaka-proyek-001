<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\StorePaperTypeRequest;
use App\Http\Requests\UpdatePaperTypeRequest;
use App\Models\PaperType;
use App\Services\StockAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StokController extends Controller
{
    public function index(StockAdmin $stock): View
    {
        return view('admin.stok.index', $stock->overview());
    }

    public function store(StorePaperTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $paperType = PaperType::query()->create([
            'name' => $data['name'],
            'course' => $data['course'],
            'specification' => $data['specification'] ?? null,
            'price' => $data['price'],
            'unit' => $data['unit'],
            'stock' => 0,
            'min_stock' => 0,
            'is_active' => true,
        ]);

        return back()->with('status', "Produk {$paperType->name} ditambahkan.");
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

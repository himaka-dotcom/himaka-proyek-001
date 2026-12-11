<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\PaperType;
use App\Models\PickupSession;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreateOrder
{
    private const MAX_CODE_ATTEMPTS = 5;

    /**
     * @param  array{user_id?:?int, name:string, student_id:string, contact?:?string, class_name?:?string, pickup_date:string, pickup_session?:?string, pickup_session_id?:?int, payment_method?:?string, notes?:?string, created_by?:?int, items:array<int,array{paper_type_id:int|string, quantity:int|string}>}  $data
     */
    public function handle(array $data): Order
    {
        if (! empty($data['idempotency_key'])) {
            $existing = $this->findIdempotentOrder($data);

            if ($existing) {
                return $existing;
            }
        }

        // shortcut: kapasitas sesi belum dicek, tambahkan saat antrean loket mulai penuh.
        $session = null;

        if (isset($data['pickup_session_id'])) {
            $session = PickupSession::query()
                ->whereKey($data['pickup_session_id'])
                ->where('is_active', true)
                ->first();

            if (! $session) {
                throw new OrderRuleViolation('Sesi pengambilan tidak tersedia.');
            }
        }

        $items = $this->normalizeItems($data['items'] ?? []);
        $types = $this->loadActiveTypes($items);

        $code = null;

        for ($attempt = 1; $attempt <= self::MAX_CODE_ATTEMPTS; $attempt++) {
            try {

                return DB::transaction(function () use ($data, $items, $types, $session, &$code) {
                    $code = $this->generateCode();

                    $order = Order::create([
                        'user_id' => $data['user_id'] ?? null,
                        'code' => $code,
                        'name' => trim($data['name']),
                        'student_id' => trim($data['student_id']),
                        'contact' => $data['contact'] ?? null,
                        'class_name' => $data['class_name'] ?? null,
                        'pickup_date' => $data['pickup_date'],
                        'pickup_session' => $session?->slug ?? $data['pickup_session'] ?? null,
                        'pickup_session_id' => $session?->id,
                        'payment_method' => $data['payment_method'] ?? null,
                        'idempotency_key' => $data['idempotency_key'] ?? null,
                        'status' => OrderStatus::Ordered,          // <-- D2
                        'payment_status' => PaymentStatus::Unpaid, // <-- D2
                        'notes' => $data['notes'] ?? null,
                        'total_amount' => 0,
                        'created_by' => $data['created_by'] ?? null,
                    ]);
                    // Riwayat awal: pesanan baru masuk antrean (setelah order ada id).
                    $order->statusHistories()->create([
                        'from_status' => null,
                        'to_status' => OrderStatus::Ordered->value,
                        'note' => 'Pesanan dibuat dari checkout.',
                        'changed_by' => $data['created_by'] ?? null,
                    ]);
                    $total = 0.0;

                    foreach ($items as $item) {
                        $type = $types[$item['paper_type_id']];

                        try {
                            $order->items()->create([
                                'paper_type_id' => $item['paper_type_id'],
                                'paper_name' => $type->name,
                                'course' => $type->course,
                                'paper_specification' => $type->specification,
                                'quantity' => $item['quantity'],
                                'unit' => $type->unit,
                                // harga selalu dari database, bukan dari input
                                'unit_price' => $type->price,
                            ]);
                        } catch (QueryException $e) {
                            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                            $message = strtolower($e->getMessage());
                            $isForeignKey = $sqlState === '23503'
                                || str_contains($message, 'foreign key')
                                || str_contains($message, 'cannot add or update a child row');

                            if (! $isForeignKey) {
                                throw $e;
                            }

                            throw new OrderRuleViolation('Ada jenis kertas yang tidak tersedia.');
                        }

                        $total += (float) $item['quantity'] * (float) $type->price;
                    }

                    // Simpan total agar laporan tidak bergantung pada item yang bisa diedit.
                    $order->update(['total_amount' => round($total, 2)]);

                    // refresh() mengambil nilai final dari DB, load() menyiapkan relasi
                    // supaya pemanggil tidak memicu lazy load.
                    return $order->refresh()->load('items.paperType');
                }, 3);

            } catch (UniqueConstraintViolationException $e) {
                // balapan dua submit identik: yang kalah mengambil order pemenang.
                // Dicek lewat query, bukan teks error, karena pesan tiap driver beda.
                if (! empty($data['idempotency_key'])) {
                    $winner = $this->findIdempotentOrder($data);

                    if ($winner) {
                        return $winner;
                    }
                }

                // Hanya ulang kalau yang bentrok adalah kode pesanan.
                // Dicek lewat query, bukan teks error, karena pesan tiap driver beda.
                if ($code !== null && Order::query()->where('code', $code)->exists()) {
                    continue;
                }

                throw $e;
            }
        }

        throw new RuntimeException('Gagal membuat kode pesanan unik, silakan coba lagi.');
    }

    /** Order lama hanya boleh dipakai ulang oleh pemilik dan NIM yang sama. */
    private function findIdempotentOrder(array $data): ?Order
    {
        $existing = Order::query()
            ->where('idempotency_key', $data['idempotency_key'])
            ->first();

        if (! $existing) {
            return null;
        }

        $sameOwner = $existing->user_id === ($data['user_id'] ?? null)
            && $existing->student_id === trim($data['student_id']);

        if (! $sameOwner) {
            throw new OrderRuleViolation('Kunci idempotensi sudah dipakai pesanan lain.');
        }

        return $existing->load('items.paperType');
    }

    /** Gabungkan jenis kertas ganda dan pastikan jumlah valid. */
    private function normalizeItems(array $rawItems): array
    {
        $merged = [];

        foreach ($rawItems as $row) {
            $typeId = (int) ($row['paper_type_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);

            if ($typeId < 1 || $qty < 1) {
                throw new OrderRuleViolation('Jenis kertas dan jumlah (minimal 1) wajib valid.');
            }

            $merged[$typeId] = ($merged[$typeId] ?? 0) + $qty;
        }

        if ($merged === []) {
            throw new OrderRuleViolation('Pesanan harus memiliki minimal satu item.');
        }

        return collect($merged)
            ->map(fn ($qty, $typeId) => ['paper_type_id' => $typeId, 'quantity' => $qty])
            ->values()
            ->all();
    }

    /** Semua jenis kertas harus ada dan aktif. */
    private function loadActiveTypes(array $items)
    {
        $ids = collect($items)->pluck('paper_type_id');
        $types = PaperType::active()->whereIn('id', $ids)->get()->keyBy('id');

        if ($types->count() !== $ids->count()) {
            throw new OrderRuleViolation('Ada jenis kertas yang tidak tersedia.');
        }

        return $types;
    }

    protected function generateCode(): string
    {
        // karakter tanpa 0/O dan 1/I supaya tidak salah baca saat disebut di loket
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $suffix = '';

        for ($i = 0; $i < 6; $i++) {
            $suffix .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return 'HMK-'.$suffix;
    }
}

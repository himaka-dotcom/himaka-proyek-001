<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\PaperType;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreateOrder
{
    private const MAX_CODE_ATTEMPTS = 5;

    /**
     * @param  array{name:string, student_id:string, contact?:?string, pickup_date:string, notes?:?string, items:array<int,array{paper_type_id:int|string, quantity:int|string}>}  $data
     */
    public function handle(array $data): Order
    {
        $items = $this->normalizeItems($data['items'] ?? []);
        $types = $this->loadActiveTypes($items);

        for ($attempt = 1; $attempt <= self::MAX_CODE_ATTEMPTS; $attempt++) {
            try {

                return DB::transaction(function () use ($data, $items, $types) {
                    $order = Order::create([
                        'code' => $this->generateCode(),
                        'name' => trim($data['name']),
                        'student_id' => trim($data['student_id']),
                        'contact' => $data['contact'] ?? null,
                        'pickup_date' => $data['pickup_date'],
                        'status' => OrderStatus::Ordered,          // <-- D2
                        'payment_status' => PaymentStatus::Unpaid, // <-- D2
                        'notes' => $data['notes'] ?? null,
                    ]);

                    foreach ($items as $item) {
                        $order->items()->create([
                            'paper_type_id' => $item['paper_type_id'],
                            'quantity' => $item['quantity'],
                            // harga selalu dari database, bukan dari input
                            'unit_price' => $types[$item['paper_type_id']]->price,
                        ]);
                    }

                    // refresh() mengambil nilai final dari DB, load() menyiapkan relasi
                    // supaya pemanggil tidak memicu lazy load.
                    return $order->refresh()->load('items.paperType');
                });

                app(OrderAdmin::class)->updateStatus($order, OrderStatus::Printed); // tidak fatal lagi
            } catch (UniqueConstraintViolationException $e) {
                // hanya ulang kalau yang bentrok adalah kode pesanan
                if (! str_contains($e->getMessage(), 'orders_code_unique')) {
                    throw $e;
                }
            }
        }

        throw new RuntimeException('Gagal membuat kode pesanan unik, silakan coba lagi.');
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

    private function generateCode(): string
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

<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\PaperType;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockAdmin
{
    public function overview(): array
    {
        $paperTypes = PaperType::query()
            ->withSum([
                'orderItems as needed' => fn ($query) => $query->whereHas(
                    'order',
                    fn ($order) => $order->whereIn('status', [
                        OrderStatus::Ordered->value,
                        OrderStatus::Printed->value,
                    ]),
                ),
            ], 'quantity')
            ->orderBy('name')
            ->get();

        $lastAudit = StockMovement::query()->max('created_at');

        $kpi = [
            'needed' => (int) $paperTypes->sum(fn (PaperType $type) => (int) $type->needed),
            'deficit' => (int) $paperTypes->sum(fn (PaperType $type) => max(0, (int) $type->needed - (int) $type->stock)),
            'deficitTypes' => $paperTypes->filter(fn (PaperType $type) => (int) $type->needed > (int) $type->stock)->count(),
            'totalTypes' => $paperTypes->count(),
            'activeTypes' => $paperTypes->filter(fn (PaperType $type) => $type->is_active)->count(),
            'inventoryValue' => (float) $paperTypes->sum(fn (PaperType $type) => (int) $type->stock * (float) $type->price),
            'queueOrders' => Order::query()->where('status', OrderStatus::Ordered->value)->count(),
            'activeOrders' => Order::query()->whereIn('status', [
                OrderStatus::Ordered->value,
                OrderStatus::Printed->value,
                OrderStatus::Ready->value,
            ])->count(),
            'lastAudit' => $lastAudit === null
                ? 'Belum ada audit'
                : Carbon::parse($lastAudit)->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB',
        ];

        return ['paperTypes' => $paperTypes, 'kpi' => $kpi];
    }

    public function adjust(
        PaperType $paperType,
        StockMovementType $type,
        int $amount,
        ?string $note,
        ?User $by,
    ): StockMovement {
        return DB::transaction(function () use ($paperType, $type, $amount, $note, $by) {
            $fresh = PaperType::query()->lockForUpdate()->findOrFail($paperType->getKey());
            $before = (int) $fresh->stock;

            [$after, $quantity] = match ($type) {
                StockMovementType::In => [$before + $amount, $amount],
                StockMovementType::Adjustment => [$amount, $amount - $before],
                StockMovementType::Out => throw new RuntimeException('Mutasi stok keluar belum didukung.'),
            };

            $fresh->update(['stock' => $after]);

            return $fresh->stockMovements()->create([
                'type' => $type,
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $note,
                'created_by' => $by?->getKey(),
            ]);
        });
    }
}

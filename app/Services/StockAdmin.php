<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaperType;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;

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
}

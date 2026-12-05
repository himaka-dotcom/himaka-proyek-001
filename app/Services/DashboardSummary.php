<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;

class DashboardSummary
{
    public function counts(): array
    {
        $counts = Order::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($n) => (int) $n);

        $get = fn (OrderStatus $status) => (int) ($counts[$status->value] ?? 0);

        return [
            'active' => $get(OrderStatus::Ordered) + $get(OrderStatus::Printed) + $get(OrderStatus::Ready),
            'queue' => $get(OrderStatus::Ordered) + $get(OrderStatus::Printed),
            'ready' => $get(OrderStatus::Ready),
            'pickedUpToday' => Order::query()
                ->where('status', OrderStatus::PickedUp->value)
                ->whereDate('picked_up_at', today())
                ->count(),
            'createdToday' => Order::query()->whereDate('created_at', today())->count(),
            'cancelled' => $get(OrderStatus::Cancelled),
        ];
    }
}

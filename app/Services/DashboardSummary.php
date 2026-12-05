<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaperType;
use Illuminate\Database\Eloquent\Collection;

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

    public function cash(): array
    {
        $receivedQuery = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereDate('paid_at', today());

        $received = (float) (clone $receivedQuery)->sum('total_amount');
        $receivedCount = (clone $receivedQuery)->count();

        $pendingQuery = Order::query()
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->whereIn('status', [
                OrderStatus::Ordered->value,
                OrderStatus::Printed->value,
                OrderStatus::Ready->value,
            ]);

        $pending = (float) (clone $pendingQuery)->sum('total_amount');
        $pendingCount = (clone $pendingQuery)->count();
        $total = $received + $pending;

        return [
            'received' => $received,
            'pending' => $pending,
            'total' => $total,
            'receivedCount' => $receivedCount,
            'pendingCount' => $pendingCount,
            'receivedPct' => $total > 0 ? (int) round($received / $total * 100) : 0,
            'pendingPct' => $total > 0 ? (int) round($pending / $total * 100) : 0,
        ];
    }

    public function lowStock(): Collection
    {
        return PaperType::query()
            ->active()
            ->lowStock()
            ->get()
            ->sortBy(fn (PaperType $type) => (int) $type->min_stock > 0
                ? (int) $type->stock / (int) $type->min_stock
                : 0)
            ->values();
    }

    public function latestOrders(int $limit = 5): Collection
    {
        return Order::query()
            ->with(['items', 'pickupSession'])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function total(): int
    {
        return Order::query()->count();
    }
}

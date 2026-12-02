<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

class OrderAdmin
{
    /** Urutan tahap yang diizinkan. Pembatalan hanya dari "ordered". */
    private const NEXT = [
        'ordered' => ['printed', 'cancelled'],
        'printed' => ['ready'],
        'ready' => ['picked_up'],
        'picked_up' => [],
        'cancelled' => [],
    ];

    /** @return array<string,int> jumlah pesanan per status */
    public function countByStatus(): array
    {
        $counts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $get = fn (OrderStatus $s) => (int) ($counts[$s->value] ?? 0);

        return [
            'ordered' => $get(OrderStatus::Ordered),
            'printed' => $get(OrderStatus::Printed),
            'ready' => $get(OrderStatus::Ready),
            'picked_up' => $get(OrderStatus::PickedUp),
            'cancelled' => $get(OrderStatus::Cancelled),
            'total_antrean' => (int) $counts->except(OrderStatus::Cancelled->value)->sum(),
        ];
    }

    /**
     * @param  array{q?:string, status?:string, payment_status?:string, pickup_date?:string}  $filters
     */
    public function search(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $status = OrderStatus::tryFrom((string) ($filters['status'] ?? ''));
        $pay = PaymentStatus::tryFrom((string) ($filters['payment_status'] ?? ''));
        $date = $filters['pickup_date'] ?? null;

        return Order::query()
            ->with('items.paperType')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w
                    ->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('student_id', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($pay, fn ($query) => $query->where('payment_status', $pay->value))
            ->when($date, fn ($query) => $query->whereDate('pickup_date', $date))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function updateStatus(Order $order, OrderStatus $new): Order
    {
        $allowed = self::NEXT[$order->status->value] ?? [];

        if (! in_array($new->value, $allowed, true)) {
            throw new InvalidArgumentException(
                "Status tidak bisa diubah dari {$order->status->label()} ke {$new->label()}."
            );
        }

        $order->update(['status' => $new]);

        return $order;
    }

    public function markPaid(Order $order): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            throw new InvalidArgumentException('Pesanan yang dibatalkan tidak bisa ditandai lunas.');
        }

        $order->update(['payment_status' => PaymentStatus::Paid]);

        return $order;
    }
}

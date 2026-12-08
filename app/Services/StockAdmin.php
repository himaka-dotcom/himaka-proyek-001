<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\PaperType;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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

            if ($type === StockMovementType::Out && $amount < 1) {
                throw new OrderRuleViolation('Jumlah stok keluar minimal 1.');
            }

            [$after, $quantity] = match ($type) {
                StockMovementType::In => [$before + $amount, $amount],
                StockMovementType::Adjustment => [$amount, $amount - $before],
                StockMovementType::Out => [$before - $amount, -$amount],
            };

            if ($after < 0) {
                throw new OrderRuleViolation(
                    "Stok {$fresh->name} tidak mencukupi (tersedia {$before}, diminta {$amount})."
                );
            }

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

    public function consumeForOrder(Order $order, ?User $actor = null): void
    {
        $items = $order->items()->get();

        if ($items->isEmpty()) {
            return;
        }

        // Urutkan id: dua pesanan selalu mengunci baris kertas dengan urutan sama (anti deadlock).
        $types = PaperType::query()
            ->lockForUpdate()
            ->whereIn('id', $items->pluck('paper_type_id'))
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $fresh = $types->get($item->paper_type_id);

            if ($fresh === null) {
                continue;
            }

            $before = (int) $fresh->stock;
            $qty = (int) $item->quantity;

            if ($before < $qty) {
                throw new OrderRuleViolation(
                    "Stok {$fresh->name} tidak mencukupi untuk pesanan {$order->code} "
                    ."(tersedia {$before}, butuh {$qty})."
                );
            }

            $after = $before - $qty;

            $fresh->update(['stock' => $after]);

            $fresh->stockMovements()->create([
                'type' => StockMovementType::Out,
                'quantity' => -$qty,                 // konvensi: out = negatif
                'stock_before' => $before,
                'stock_after' => $after,
                'reference' => $order->code,         // kolom reference memang untuk kode pesanan
                'note' => "Pengurangan stok untuk pesanan {$order->code}.",
                'created_by' => $actor?->getKey(),
            ]);
        }
    }
}
<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use DateTimeImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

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

    /** Status yang masih boleh dilunasi (sebelum serah terima). */
    private const PAYABLE = ['ordered', 'printed', 'ready'];

    /** D1 */
    public function countByStatus(): array
    {
        $counts = Order::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($n) => (int) $n);

        $get = fn (OrderStatus $s) => (int) ($counts[$s->value] ?? 0);

        $queue = $get(OrderStatus::Ordered)
            + $get(OrderStatus::Printed)
            + $get(OrderStatus::Ready);

        return [
            'ordered' => $get(OrderStatus::Ordered),
            'printed' => $get(OrderStatus::Printed),
            'ready' => $get(OrderStatus::Ready),
            'picked_up' => $get(OrderStatus::PickedUp),
            'cancelled' => $get(OrderStatus::Cancelled),
            'total_antrean' => $queue,
        ];
    }

    /** D6 */
    public function search(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $status = $this->parseEnum(OrderStatus::class, $filters['status'] ?? null);
        $pay = $this->parseEnum(PaymentStatus::class, $filters['payment_status'] ?? null);
        $date = $this->parseDate($filters['pickup_date'] ?? null);

        // Klien tidak bisa memaksa limit negatif / raksasa.
        $perPage = max(1, min(100, $perPage));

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
            // Rentang sehari, bukan whereDate(): date(pickup_date) mematikan index.
            // Kolom date di sqlite menyimpan "Y-m-d H:i:s", jadi perbandingan
            // persis dengan "Y-m-d" tidak pernah cocok di test.
            ->when($date, fn ($query) => $query->whereBetween('pickup_date', [$date.' 00:00:00', $date.' 23:59:59']))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Nilai kosong -> null (tanpa filter). Nilai ngawur -> exception,
     * bukan diabaikan diam-diam seperti tryFrom() sebelumnya.
     *
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T|null
     */

    /** D3 — ganti method lama */
    public function updateStatus(Order $order, OrderStatus $new): Order
    {
        return DB::transaction(function () use ($order, $new) {
            $fresh = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $current = $fresh->status;

            if (! $current instanceof OrderStatus) {
                throw new RuntimeException(
                    "Status pesanan {$fresh->code} tidak valid; jalankan perbaikan data."
                );
            }

            $allowed = self::NEXT[$current->value] ?? [];

            if (! in_array($new->value, $allowed, true)) {
                throw new OrderRuleViolation(
                    "Status tidak bisa diubah dari {$current->label()} ke {$new->label()}."
                );
            }

            if ($new === OrderStatus::PickedUp && $fresh->payment_status !== PaymentStatus::Paid) {
                throw new OrderRuleViolation(
                    'Pesanan belum lunas. Lunasi dulu atau gunakan serah terima tunai (handover).'
                );
            }

            $fresh->update(['status' => $new]);

            return $fresh;
        });
    }

    /** D3 — ganti method lama */
    public function markPaid(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $fresh = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($fresh->status === OrderStatus::Cancelled) {
                throw new OrderRuleViolation('Pesanan yang dibatalkan tidak bisa ditandai lunas.');
            }

            if ($fresh->payment_status === PaymentStatus::Paid) {
                throw new OrderRuleViolation('Pesanan sudah lunas.');
            }

            if (! in_array($fresh->status?->value, self::PAYABLE, true)) {
                throw new OrderRuleViolation(
                    'Pelunasan hanya bisa dilakukan sebelum pesanan diserahkan.'
                );
            }

            $fresh->update(['payment_status' => PaymentStatus::Paid]);

            return $fresh;
        });
    }

    /** D3 — method BARU (tidak menggantikan apa pun) */
    public function handover(Order $order, bool $collectCash = true): Order
    {
        return DB::transaction(function () use ($order, $collectCash) {
            $fresh = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($fresh->status !== OrderStatus::Ready) {
                throw new OrderRuleViolation(
                    'Hanya pesanan berstatus "Siap Diambil di Loket" yang bisa diserahkan.'
                );
            }

            $unpaid = $fresh->payment_status !== PaymentStatus::Paid;

            if ($unpaid && ! $collectCash) {
                throw new OrderRuleViolation(
                    'Pesanan belum lunas; lunasi dulu atau serahkan dengan pembayaran tunai.'
                );
            }

            $fresh->update([
                'status' => OrderStatus::PickedUp,
                'payment_status' => PaymentStatus::Paid,
            ]);

            return $fresh;
        });
    }

    /**
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T|null
     */
    private function parseEnum(string $enum, mixed $raw): ?object
    {
        $value = trim((string) $raw);

        if ($value === '') {
            return null;
        }

        $case = $enum::tryFrom($value);

        if ($case === null) {
            throw new OrderRuleViolation("Nilai filter \"{$value}\" tidak dikenal.");
        }

        return $case;
    }

    private function parseDate(mixed $raw): ?string
    {
        $value = trim((string) $raw);

        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new OrderRuleViolation('Format tanggal filter harus YYYY-MM-DD.');
        }

        return $value;
    }
}

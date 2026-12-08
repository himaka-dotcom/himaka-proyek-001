<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderStatusHistory;
use App\Models\User;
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

    /** Kolom timestamp yang wajib terisi saat memasuki status tertentu. */
    private const STAMPS = [
        'printed' => 'printed_at',
        'ready' => 'ready_at',
        'picked_up' => 'picked_up_at',
        'cancelled' => 'cancelled_at',
    ];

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
     * D3 + (baru) audit trail: setiap transisi menulis stempel waktu tahap
     * (printed_at/ready_at/picked_up_at/cancelled_at), kolom updated_by,
     * dan satu baris order_status_histories.
     *
     * @param  string|null  $reason  wajib diisi saat $new === Cancelled
     */
    public function updateStatus(
        Order $order,
        OrderStatus $new,
        ?User $actor = null,
        ?string $reason = null
    ): Order {
        return DB::transaction(function () use ($order, $new, $actor, $reason) {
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

            $reason = $reason !== null ? trim($reason) : null;

            if ($new === OrderStatus::Cancelled && ($reason === null || $reason === '')) {
                throw new OrderRuleViolation('Alasan pembatalan wajib diisi.');
            }

            $payload = [
                'status' => $new,
                'updated_by' => $actor?->getKey(),
            ];

            // Stempel waktu tahap: hanya sekali, tidak ditimpa saat transisi ulang.
            $stamp = self::STAMPS[$new->value] ?? null;

            if ($stamp !== null && $fresh->getAttribute($stamp) === null) {
                $payload[$stamp] = now();
            }

            if ($new === OrderStatus::Cancelled) {
                $payload['cancelled_reason'] = $reason;
            }

            // Deduksi stok tepat saat pesanan selesai dicetak (printed -> ready).
            if ($new === OrderStatus::Ready) {
                app(StockAdmin::class)->consumeForOrder($fresh, $actor);
            }

            $fresh->update($payload);

            $this->recordHistory($fresh, $current, $new, $actor, $this->defaultNote($new));

            return $fresh;
        });
    }

    /** D3 — pelunasan mencatat paid_at + payment_method + ledger order_payments. */
    public function markPaid(
        Order $order,
        ?User $actor = null,
        ?PaymentMethod $method = null
    ): Order {
        return DB::transaction(function () use ($order, $actor, $method) {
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

            $method ??= $fresh->payment_method ?? PaymentMethod::Cash;
            $at = $fresh->paid_at ?? now();

            $fresh->update([
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => $method,
                'paid_at' => $at,
                'updated_by' => $actor?->getKey(),
            ]);

            $this->recordPayment(
                $fresh,
                $method,
                (float) $fresh->total_amount,
                $actor,
                'Pelunasan via '.$method->label().'.'
            );

            return $fresh;
        });
    }

    /**
     * D3 — serah terima atomic: status -> picked_up + picked_up_at.
     * Bila belum lunas dan $collectCash, tunai COD ikut dicatat (paid + ledger).
     */
    public function handover(Order $order, bool $collectCash = true, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $collectCash, $actor) {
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

            $payload = [
                'status' => OrderStatus::PickedUp,
                'picked_up_at' => $fresh->picked_up_at ?? now(),
                'updated_by' => $actor?->getKey(),
            ];

            if ($unpaid) {
                $method = $fresh->payment_method ?? PaymentMethod::Cash;
                $payload['payment_status'] = PaymentStatus::Paid;
                $payload['payment_method'] = $method;
                $payload['paid_at'] = $fresh->paid_at ?? now();

                $this->recordPayment(
                    $fresh,
                    $method,
                    (float) $fresh->total_amount,
                    $actor,
                    'Pelunasan tunai saat serah terima (COD).'
                );
            }

            $fresh->update($payload);

            $this->recordHistory(
                $fresh,
                OrderStatus::Ready,
                OrderStatus::PickedUp,
                $actor,
                'Berkas diserahkan kepada mahasiswa.'
            );

            return $fresh;
        });
    }

    /** Ledger pembayaran: satu baris per pelunasan (untuk keuangan & panel detail). */
    private function recordPayment(
        Order $order,
        PaymentMethod $method,
        float $amount,
        ?User $actor,
        ?string $note = null
    ): OrderPayment {
        return $order->payments()->create([
            'method' => $method,
            'status' => PaymentRecordStatus::Paid,
            'amount' => round($amount, 2),
            'reference' => 'PAY-'.$order->code.'-'.now()->format('ymdHis'),
            'paid_at' => now(),
            'received_by' => $actor?->getKey(),
            'notes' => $note,
        ]);
    }

    /** Jejak perubahan status yang dibaca panel detail (statusHistories). */
    private function recordHistory(
        Order $order,
        ?OrderStatus $from,
        OrderStatus $to,
        ?User $actor,
        ?string $note = null
    ): OrderStatusHistory {
        return $order->statusHistories()->create([
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'note' => $note,
            'changed_by' => $actor?->getKey(),
        ]);
    }

    private function defaultNote(OrderStatus $to): string
    {
        return match ($to) {
            OrderStatus::Printed => 'Berkas masuk antrean cetak & jilid.',
            OrderStatus::Ready => 'Selesai dicetak, siap diambil di loket.',
            OrderStatus::PickedUp => 'Berkas diserahkan kepada mahasiswa.',
            OrderStatus::Cancelled => 'Pesanan dibatalkan petugas.',
            default => 'Status pesanan diperbarui petugas.',
        };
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
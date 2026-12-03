<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderReport
{
    /** Total jumlah per jenis kertas. Pesanan batal selalu dikecualikan. */
    public function perPaperType(?OrderStatus $status = null): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('paper_types', 'paper_types.id', '=', 'order_items.paper_type_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->when($status, fn ($q) => $q->where('orders.status', $status->value))
            ->groupBy('paper_types.id', 'paper_types.name', 'paper_types.course')
            ->orderBy('paper_types.name')
            ->get([
                'paper_types.id',
                'paper_types.name',
                'paper_types.course',
                DB::raw('SUM(order_items.quantity) as total_quantity'),
                DB::raw('SUM(order_items.quantity * order_items.unit_price) as total_amount'),
            ]);
    }

    /** @return array{expected:float, paid:float, unpaid:float} dalam rupiah */
    public function money(): array
    {
        $base = fn () => DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value);

        $expr = 'SUM(order_items.quantity * order_items.unit_price)';

        $expected = (float) $base()->selectRaw("$expr as t")->value('t');
        $paid = (float) $base()
            ->where('orders.payment_status', PaymentStatus::Paid->value)
            ->selectRaw("$expr as t")->value('t');

        return [
            'expected' => round($expected, 2),
            'paid' => round($paid, 2),
            'unpaid' => round($expected - $paid, 2),
        ];
    }

    public function exportOrders(): StreamedResponse
    {
        $filename = 'pesanan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Nama', 'NIM', 'Kontak', 'Tanggal Ambil', 'Status', 'Status Bayar', 'Item', 'Total (Rp)', 'Catatan']);

            DB::table('orders')->orderBy('id')->chunk(200, function ($orders) use ($out) {
                $items = DB::table('order_items')
                    ->join('paper_types', 'paper_types.id', '=', 'order_items.paper_type_id')
                    ->whereIn('order_items.order_id', $orders->pluck('id'))
                    ->get(['order_items.order_id', 'paper_types.name', 'order_items.quantity', 'order_items.unit_price'])
                    ->groupBy('order_id');

                foreach ($orders as $o) {
                    $rows = $items->get($o->id, collect());
                    fputcsv($out, [
                        $o->code,
                        $this->safe($o->name),
                        $this->safe($o->student_id),
                        $this->safe($o->contact),
                        round((float) $rows->sum(fn ($r) => $r->quantity * $r->unit_price), 2),
                        substr((string) $o->pickup_date, 0, 10),
                        OrderStatus::from($o->status)->label(),
                        PaymentStatus::from($o->payment_status)->label(),
                        $rows->map(fn ($r) => "{$r->name} x{$r->quantity}")->implode('; '),
                        (int) $rows->sum(fn ($r) => $r->quantity * $r->unit_price),
                        $this->safe($o->notes),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportRecap(): StreamedResponse
    {
        $filename = 'rekap-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Jenis Kertas', 'Mata Kuliah', 'Jumlah Cetak', 'Total (Rp)']);

            foreach ($this->perPaperType() as $r) {
                fputcsv($out, [$this->safe($r->name), $this->safe($r->course), (int) $r->total_quantity, round((float) $r->total_amount, 2)]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah CSV injection: nilai berawalan = + - @ dianggap rumus oleh Excel. */
    private function safe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}

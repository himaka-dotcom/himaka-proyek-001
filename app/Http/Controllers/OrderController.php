<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\LookupOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\CreateOrder;
use App\Services\OrderAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, CreateOrder $orders): RedirectResponse
    {
        $order = $orders->handle(array_merge($request->validated(), [
            'user_id' => $request->user()?->id,
        ]));

        if ($request->user()) {
            return redirect()
                ->route('riwayat-pesanan')
                ->with('status', "Pesanan {$order->code} berhasil dibuat.")
                ->with('order_created', true);
        }

        return redirect()
            ->route('orders.lookup', [
                'code' => $order->code,
                'student_id' => $order->student_id,
            ])
            ->with('status', "Pesanan {$order->code} berhasil dibuat.");
    }

    public function lookup(LookupOrderRequest $request): View
    {
        $order = null;

        if ($request->filled('code') && $request->filled('student_id')) {
            $order = Order::query()
                ->lookup((string) $request->input('code'), (string) $request->input('student_id'))
                ->with(['items.paperType', 'pickupSession'])
                ->first();

            abort_if($order === null, 404, 'Pesanan tidak ditemukan. Periksa kode dan NIM.');
        }

        return view('pages.cek-status-tiket', ['order' => $order]);
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderAdmin $admin
    ): RedirectResponse {
        $status = OrderStatus::from($request->validated('status'));
        $reason = trim((string) ($request->validated('cancelled_reason') ?? ''));

        $admin->updateStatus(
            $order,
            $status,
            $request->user(),
            $reason !== '' ? $reason : null
        );

        $message = match ($status) {
            OrderStatus::Cancelled => 'Pesanan dibatalkan.',
            OrderStatus::Printed => "Pesanan {$order->code} masuk tahap cetak; slip cetak disiapkan.",
            default => 'Status pesanan diperbarui.',
        };

        $redirect = back()->with('status', $message);

        // Semi-otomatis: transisi ke "Sedang Dicetak & Dijilid" memicu dialog
        // cetak slip pada muat ulang berikutnya (flash sekali pakai).
        if ($status === OrderStatus::Printed) {
            $redirect->with('print_order', $order->getKey());
        }

        return $redirect;
    }

    public function markPaid(Request $request, Order $order, OrderAdmin $admin): RedirectResponse
    {
        $admin->markPaid($order, $request->user());

        return back()->with('status', 'Pesanan ditandai lunas.');
    }


    public function handover(Request $request, Order $order, OrderAdmin $admin): RedirectResponse
    {
        // collect_cash=0 -> hanya boleh kalau sudah lunas
        $admin->handover($order, $request->boolean('collect_cash'), $request->user());

        return back()->with('status', 'Pesanan diserahkan.');
    }
}

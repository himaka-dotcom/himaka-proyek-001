<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\View\View;

class KeuanganController extends Controller
{
    public function index(): View
    {
        $base = Order::query()->where('status', '!=', OrderStatus::Cancelled->value);

        $potential = (float) (clone $base)->sum('total_amount');
        $received = (float) (clone $base)->where('payment_status', PaymentStatus::Paid)->sum('total_amount');
        $receivable = (float) (clone $base)->where('payment_status', PaymentStatus::Unpaid)->sum('total_amount');
        $orders = (clone $base)->count();
        $paidOrders = (clone $base)->where('payment_status', PaymentStatus::Paid)->count();
        $unpaidOrders = (clone $base)->where('payment_status', PaymentStatus::Unpaid)->count();

        $kpi = [
            'potential' => $potential,
            'received' => $received,
            'receivable' => $receivable,
            'orders' => $orders,
            'paidOrders' => $paidOrders,
            'unpaidOrders' => $unpaidOrders,
            'paidPct' => $potential > 0 ? (int) round($received / $potential * 100) : 0,
            'unpaidPct' => $potential > 0 ? (int) round($receivable / $potential * 100) : 0,
        ];

        $methods = (clone $base)
            ->where('payment_status', PaymentStatus::Paid)
            ->selectRaw("coalesce(payment_method, 'lainnya') as method, sum(total_amount) as amount")
            ->groupBy('method')
            ->pluck('amount', 'method');

        $items = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('order_items.paper_name', 'order_items.unit', 'order_items.unit_price')
            ->orderBy('order_items.paper_name')
            ->selectRaw('order_items.paper_name, order_items.unit, order_items.unit_price')
            ->selectRaw('sum(order_items.quantity) as sold')
            ->selectRaw(
                'sum(case when orders.payment_status = ? then order_items.quantity else 0 end) as paid_qty,
                 sum(case when orders.payment_status = ? then order_items.quantity * order_items.unit_price else 0 end) as paid_amount,
                 sum(case when orders.payment_status = ? then order_items.quantity else 0 end) as unpaid_qty,
                 sum(case when orders.payment_status = ? then order_items.quantity * order_items.unit_price else 0 end) as unpaid_amount,
                 sum(order_items.quantity * order_items.unit_price) as subtotal',
                [PaymentStatus::Paid->value, PaymentStatus::Paid->value, PaymentStatus::Unpaid->value, PaymentStatus::Unpaid->value],
            )
            ->get();

        return view('admin.keuangan.index', compact('items', 'kpi', 'methods'));
    }
}

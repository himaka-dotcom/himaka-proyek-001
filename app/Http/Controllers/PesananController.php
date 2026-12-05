<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchOrderRequest;
use App\Models\Order;
use App\Services\OrderAdmin;
use App\Services\OrderReport;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PesananController extends Controller
{
    public function index(SearchOrderRequest $request, OrderAdmin $admin): View
    {
        // Panel detail dibuka lewat ?detail={id}; relasi dimuat sekaligus.
        $detail = $request->filled('detail')
            ? Order::query()
                ->with(['items.paperType', 'payments.receivedBy', 'files.uploadedBy', 'statusHistories.changedBy'])
                ->findOrFail($request->integer('detail'))
            : null;

        return view('admin.pesanan.index', [
            'orders' => $admin->search(
                $request->validated(),
                (int) $request->input('per_page', 10)
            ),
            'counts' => $admin->countByStatus(),
            'filters' => $request->validated(),
            'detail' => $detail,
        ]);
    }

    public function export(OrderReport $report): StreamedResponse
    {
        return $report->exportOrders();
    }
}

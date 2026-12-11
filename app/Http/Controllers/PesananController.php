<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchOrderRequest;
use App\Http\Requests\StoreManualOrderRequest;
use App\Models\Order;
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Services\CreateOrder;
use App\Services\OrderAdmin;
use App\Services\OrderReport;
use Illuminate\Http\RedirectResponse;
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
            'printSlip' => $this->printSlip(),
        ]);
    }

    public function create(): View
    {
        return view('admin.pesanan.create', [
            'paperTypes' => PaperType::query()
                ->active()
                ->orderBy('name')
                ->get(),
            'pickupSessions' => PickupSession::query()
                ->active()
                ->ordered()
                ->get(),
        ]);
    }

    public function storeManual(StoreManualOrderRequest $request, CreateOrder $orders): RedirectResponse
    {
        $data = $request->validated();

        // Implementasi saat ini: hanya satu paket yang dijual.
        $paperType = PaperType::query()->active()->firstOrFail();

        $session = PickupSession::query()
            ->active()
            ->findOrFail($data['pickup_session_id']);

        $order = $orders->handle([
            'name' => $data['name'],
            'student_id' => $data['student_id'],
            'contact' => $data['contact'] ?? null,
            'pickup_date' => $data['pickup_date'],
            'pickup_session' => $session->slug,
            'pickup_session_id' => $session->id,
            'notes' => $data['notes'] ?? null,
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'created_by' => $request->user()?->getKey(),
            'items' => [
                [
                    'paper_type_id' => $paperType->id,
                    'quantity' => $data['quantity'],
                ],
            ],
        ]);

        // Replay idempotency mengembalikan order lama: jangan klaim order baru dibuat.
        $status = $order->wasRecentlyCreated
            ? "Pesanan manual {$order->code} berhasil dibuat."
            : "Pesanan manual {$order->code} sudah pernah dibuat.";

        return redirect()
            ->route('pesanan')
            ->with('status', $status);
    }

    public function export(OrderReport $report): StreamedResponse
    {
        return $report->exportOrders();
    }

    /**
     * Pesanan yang barusan dicetak lewat aksi baris (flash "print_order").
     * Dicari berdasar id tanpa filter aktif, jadi slip tetap tampil walau
     * statusnya sudah tidak cocok dengan tab/filter yang sedang terbuka.
     */
    private function printSlip(): ?Order
    {
        $id = session('print_order');

        if ($id === null || ! ctype_digit((string) $id)) {
            return null;
        }

        return Order::query()
            ->with(['items.paperType'])
            ->find((int) $id);
    }
}

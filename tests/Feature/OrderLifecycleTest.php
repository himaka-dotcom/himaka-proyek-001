<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private OrderAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = app(OrderAdmin::class);
    }

    public function test_update_status_menulis_stempel_waktu_dan_riwayat(): void
    {
        $petugas = User::factory()->admin()->create();
        $order = $this->order(OrderStatus::Ordered);

        $this->admin->updateStatus($order, OrderStatus::Printed, $petugas);
        $order->refresh();

        $this->assertNotNull($order->printed_at);
        $this->assertNull($order->ready_at);
        $this->assertSame($petugas->id, $order->updated_by);

        $history = $order->statusHistories()
            ->where('to_status', OrderStatus::Printed->value)
            ->first();
        $this->assertNotNull($history);
        $this->assertSame(OrderStatus::Ordered, $history->from_status);
        $this->assertSame($petugas->id, $history->changed_by);
    }

    public function test_serah_terima_menulis_picked_up_at_dan_riwayat(): void
    {
        $order = $this->order(OrderStatus::Ready, PaymentStatus::Paid);

        $this->admin->handover($order, collectCash: false);
        $order->refresh();

        $this->assertNotNull($order->picked_up_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => OrderStatus::Ready->value,
            'to_status' => OrderStatus::PickedUp->value,
        ]);
    }

    public function test_mark_paid_menulis_paid_at_metode_dan_ledger(): void
    {
        $petugas = User::factory()->admin()->create();
        $order = $this->order(OrderStatus::Printed, PaymentStatus::Unpaid, total: 50000);

        $this->admin->markPaid($order, $petugas, PaymentMethod::Qris);
        $order->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(PaymentMethod::Qris, $order->payment_method);
        $this->assertNotNull($order->paid_at);
        $this->assertSame($petugas->id, $order->updated_by);

        $payment = $order->payments()->first();
        $this->assertNotNull($payment);
        $this->assertSame(PaymentMethod::Qris, $payment->method);
        $this->assertSame('50000.00', (string) $payment->amount);
        $this->assertSame($petugas->id, $payment->received_by);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_mark_paid_tidak_menggandakan_ledger(): void
    {
        $order = $this->order(OrderStatus::Printed, PaymentStatus::Unpaid, total: 50000);

        $this->admin->markPaid($order);

        try {
            $this->admin->markPaid($order->refresh());
            $this->fail('Pelunasan kedua seharusnya ditolak.');
        } catch (OrderRuleViolation) {
            // diharapkan
        }

        $this->assertSame(1, $order->payments()->count());
    }

    public function test_handover_cod_menandai_lunas_dan_mencatat_tunai(): void
    {
        $order = $this->order(OrderStatus::Ready, PaymentStatus::Unpaid, total: 50000);

        $this->admin->handover($order, collectCash: true);
        $order->refresh();

        $this->assertSame(OrderStatus::PickedUp, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->picked_up_at);
        $this->assertSame(PaymentMethod::Cash, $order->payments()->first()?->method);
    }

    public function test_pembatalan_wajib_punya_alasan(): void
    {
        $order = $this->order(OrderStatus::Ordered);

        $this->expectException(OrderRuleViolation::class);
        $this->admin->updateStatus($order, OrderStatus::Cancelled, null, '  ');
    }

    public function test_http_batal_tanpa_alasan_ditolak(): void
    {
        $order = $this->order(OrderStatus::Ordered);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHasErrors('cancelled_reason');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'ordered']);
    }

    public function test_http_batal_dengan_alasan_mengisi_kolom(): void
    {
        $order = $this->order(OrderStatus::Ordered);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), [
                'status' => 'cancelled',
                'cancelled_reason' => 'Salah unggah berkas PDF.',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame('Salah unggah berkas PDF.', $order->cancelled_reason);
    }

    public function test_http_lunasi_menulis_ledger(): void
    {
        $order = $this->order(OrderStatus::Printed, PaymentStatus::Unpaid, total: 75000);

        $this->actingAs(User::factory()->treasurer()->create())
            ->patch(route('orders.payment', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertNotNull($order->paid_at);
        $this->assertSame(1, $order->payments()->count());
        $this->assertSame(75000.0, (float) $order->payments()->first()->amount);
    }

    /** Regresi: KPI dashboard dulu selalu 0 karena paid_at/picked_up_at tak pernah diisi. */
    public function test_kpi_dashboard_terisi_setelah_operasi_nyata(): void
    {
        $order = $this->order(OrderStatus::Ready, PaymentStatus::Unpaid, total: 50000);

        $this->admin->handover($order, collectCash: true);

        $summary = app(\App\Services\DashboardSummary::class);

        $this->assertSame(1, $summary->counts()['pickedUpToday']);
        $this->assertSame(50000.0, $summary->cash()['received']);
        $this->assertSame(1, $summary->cash()['receivedCount']);
    }

    private function order(
        OrderStatus $status,
        PaymentStatus $payment = PaymentStatus::Unpaid,
        int $total = 0
    ): Order {
        return Order::factory()->create([
            'status' => $status,
            'payment_status' => $payment,
            'total_amount' => $total,
            'pickup_date' => now()->toDateString(),
        ]);
    }
}
<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Services\OrderAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    private OrderAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = app(OrderAdmin::class);
    }

    /** Regresi D1: dulu semua nilai 0. */
    public function test_count_by_status_mengembalikan_angka_sebenarnya(): void
    {
        $this->order(OrderStatus::Ordered);
        $this->order(OrderStatus::Ordered);
        $this->order(OrderStatus::Printed);
        $this->order(OrderStatus::Ready);
        $this->order(OrderStatus::PickedUp, PaymentStatus::Paid);
        $this->order(OrderStatus::Cancelled);

        $counts = $this->admin->countByStatus();

        $this->assertSame(2, $counts['ordered']);
        $this->assertSame(1, $counts['printed']);
        $this->assertSame(1, $counts['ready']);
        $this->assertSame(1, $counts['picked_up']);
        $this->assertSame(1, $counts['cancelled']);
        // antrean aktif = ordered + printed + ready (bukan picked_up)
        $this->assertSame(4, $counts['total_antrean']);
    }

    public function test_count_by_status_saat_database_kosong(): void
    {
        $this->assertSame([
            'ordered' => 0,
            'printed' => 0,
            'ready' => 0,
            'picked_up' => 0,
            'cancelled' => 0,
            'total_antrean' => 0,
        ], $this->admin->countByStatus());
    }

    /** Regresi D6: perPage=-1 dulu QueryException. */
    public function test_per_page_di_clamp(): void
    {
        $this->order(OrderStatus::Ordered);
        $this->order(OrderStatus::Ordered);

        $this->assertSame(1, $this->admin->search([], 0)->perPage());
        $this->assertSame(1, $this->admin->search([], -7)->perPage());
        $this->assertSame(100, $this->admin->search([], 9999)->perPage());
        $this->assertSame(2, $this->admin->search([], 10)->total());
    }

    public function test_filter_status_tidak_valid_ditolak(): void
    {
        $this->expectException(OrderRuleViolation::class);
        $this->admin->search(['status' => 'selesai']);
    }

    public function test_filter_payment_tidak_valid_ditolak(): void
    {
        $this->expectException(OrderRuleViolation::class);
        $this->admin->search(['payment_status' => 'lunas-sebagian']);
    }

    public function test_filter_tanggal_tidak_valid_ditolak(): void
    {
        $this->expectException(OrderRuleViolation::class);
        $this->admin->search(['pickup_date' => '31-12-2026']);
    }

    public function test_pencarian_dan_filter_bekerja(): void
    {
        $target = $this->order(OrderStatus::Ready, PaymentStatus::Paid);
        $target->update(['code' => 'HMK-ABCDEF', 'name' => 'Siti Aminah']);

        $this->order(OrderStatus::Ordered);

        $result = $this->admin->search(['q' => 'abcdef', 'status' => 'ready', 'payment_status' => 'paid']);

        $this->assertSame(1, $result->total());
        $this->assertSame('HMK-ABCDEF', $result->first()->code);
    }

    public function test_transisi_status_berurutan_bisa(): void
    {
        $order = $this->order(OrderStatus::Ordered);

        $this->assertSame(
            OrderStatus::Printed,
            $this->admin->updateStatus($order, OrderStatus::Printed)->status
        );

        $this->assertSame(
            OrderStatus::Ready,
            $this->admin->updateStatus($order->refresh(), OrderStatus::Ready)->status
        );

        $order->refresh()->update(['payment_status' => PaymentStatus::Paid]);

        $this->assertSame(
            OrderStatus::PickedUp,
            $this->admin->updateStatus($order->refresh(), OrderStatus::PickedUp)->status
        );
    }

    public function test_transisi_tidak_valid_ditolak(): void
    {
        $order = $this->order(OrderStatus::Ordered);

        $this->expectException(OrderRuleViolation::class);
        $this->admin->updateStatus($order, OrderStatus::Ready); // harus lewat printed
    }

    /** Inti D3: tidak boleh picked_up saat belum lunas. */
    public function test_picked_up_ditolak_saat_belum_lunas(): void
    {
        $order = $this->order(OrderStatus::Ready, PaymentStatus::Unpaid);

        try {
            $this->admin->updateStatus($order, OrderStatus::PickedUp);
            $this->fail('Transisi seharusnya ditolak.');
        } catch (OrderRuleViolation) {
            // expected
        }

        $this->assertSame(OrderStatus::Ready, $order->refresh()->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
    }

    public function test_handover_melunasi_dan_mengambil_sekaligus(): void
    {
        $order = $this->order(OrderStatus::Ready, PaymentStatus::Unpaid);

        $result = $this->admin->handover($order, collectCash: true);

        $this->assertSame(OrderStatus::PickedUp, $result->status);
        $this->assertSame(PaymentStatus::Paid, $result->payment_status);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'picked_up',
            'payment_status' => 'paid',
        ]);
    }

    public function test_handover_tanpa_pelunasan_ditolak_dan_data_tidak_berubah(): void
    {
        $order = $this->order(OrderStatus::Ready, PaymentStatus::Unpaid);

        try {
            $this->admin->handover($order, collectCash: false);
            $this->fail('Handover seharusnya ditolak.');
        } catch (OrderRuleViolation) {
            // expected
        }

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'ready',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_handover_ditolak_jika_belum_siap_diambil(): void
    {
        $order = $this->order(OrderStatus::Printed, PaymentStatus::Paid);

        $this->expectException(OrderRuleViolation::class);
        $this->admin->handover($order);
    }

    public function test_mark_paid_ditolak_untuk_pesanan_batal(): void
    {
        $order = $this->order(OrderStatus::Cancelled);

        $this->expectException(OrderRuleViolation::class);
        $this->admin->markPaid($order);
    }

    public function test_mark_paid_ditolak_setelah_diambil(): void
    {
        $order = $this->order(OrderStatus::PickedUp, PaymentStatus::Unpaid);

        $this->expectException(OrderRuleViolation::class);
        $this->admin->markPaid($order);
    }

    public function test_mark_paid_ditolak_jika_sudah_lunas(): void
    {
        $order = $this->order(OrderStatus::Ready, PaymentStatus::Paid);

        $this->expectException(OrderRuleViolation::class);
        $this->admin->markPaid($order);
    }

    public function test_mark_paid_berhasil_sebelum_serah_terima(): void
    {
        $order = $this->order(OrderStatus::Printed, PaymentStatus::Unpaid);

        $this->assertSame(PaymentStatus::Paid, $this->admin->markPaid($order)->payment_status);
    }

    private function order(
        OrderStatus $status,
        PaymentStatus $payment = PaymentStatus::Unpaid
    ): Order {
        return Order::factory()->create([
            'status' => $status,
            'payment_status' => $payment,
        ]);
    }
}

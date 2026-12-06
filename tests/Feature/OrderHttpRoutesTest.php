<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderHttpRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_cek_status_bisa_dibuka(): void
    {
        $this->get('/cek-status-tiket')->assertOk();
    }

    public function test_cek_status_dengan_kode_dan_nim_tidak_error(): void
    {
        Order::factory()->create([
            'code' => 'HMK-LOOKUP',
            'student_id' => '2110512001',
        ]);

        // Halaman hasil masih statis; yang diuji: request class valid & tidak 500.
        $this->get('/cek-status-tiket?code=HMK-LOOKUP&student_id=2110512001')
            ->assertOk();
    }

    public function test_cek_status_kode_tidak_dikenal_404(): void
    {
        $this->get('/cek-status-tiket?code=HMK-NOPE&student_id=000000000')
            ->assertNotFound();
    }

    public function test_admin_bisa_mengubah_status_lewat_http(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Ordered]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), ['status' => 'printed'])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Printed, $order->fresh()->status);
    }

    public function test_transisi_status_ilegal_ditolak(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Ordered]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), ['status' => 'ready'])
            ->assertSessionHasErrors('order');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'ordered']);
    }

    public function test_admin_bisa_menandai_lunas_lewat_http(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Printed,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->actingAs(User::factory()->treasurer()->create())
            ->patch(route('orders.payment', $order))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_admin_bisa_serah_terima_tunai(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->actingAs(User::factory()->treasurer()->create())
            ->post(route('orders.handover', $order), ['collect_cash' => 1])
            ->assertRedirect();

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::PickedUp, $fresh->status);
        $this->assertSame(PaymentStatus::Paid, $fresh->payment_status);
    }

    public function test_admin_tidak_boleh_menandai_lunas_atau_serah_terima(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.payment', $order))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('orders.handover', $order), ['collect_cash' => 1])
            ->assertForbidden();
    }

    public function test_mahasiswa_tidak_boleh_mengubah_status(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Ordered]);

        $this->actingAs(User::factory()->create())
            ->patch(route('orders.status', $order), ['status' => 'printed'])
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Ordered]);

        $this->patch(route('orders.status', $order), ['status' => 'printed'])
            ->assertRedirect(route('login'));
    }
}

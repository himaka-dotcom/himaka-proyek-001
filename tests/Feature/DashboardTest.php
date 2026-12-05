<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_renders(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Utama')
            ->assertSee('Admin Portal');
    }

    public function test_sapaan_dan_kpi_mengikuti_user_dan_database(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Admin Uji']);
        $user->profile()->create([
            'position' => 'Admin Lab',
            'division' => 'Sekretariat D.507',
            'shift' => 'Pagi (08:00 - 12:00)',
        ]);

        Order::factory()->create(['status' => OrderStatus::Ordered]);
        Order::factory()->create(['status' => OrderStatus::Printed]);
        Order::factory()->create(['status' => OrderStatus::Ready]);
        Order::factory()->pickedUp()->create(['picked_up_at' => now()]);
        Order::factory()->cancelled()->create();

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();

        $response
            ->assertSee('Admin Uji')
            ->assertSee('Admin Lab')
            ->assertSee('Sekretariat D.507')
            ->assertSee('Pagi (08:00 - 12:00)')
            ->assertSee(now()->locale('id')->translatedFormat('l, d F Y'));

        $this->assertSame([
            'active' => 3,
            'queue' => 2,
            'ready' => 1,
            'pickedUpToday' => 1,
            'createdToday' => 5,
            'cancelled' => 1,
        ], $response->viewData('counts'));
    }

    public function test_dashboard_kosong_menampilkan_nol(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertOk();

        $this->assertSame([
            'active' => 0,
            'queue' => 0,
            'ready' => 0,
            'pickedUpToday' => 0,
            'createdToday' => 0,
            'cancelled' => 0,
        ], $response->viewData('counts'));
    }

    public function test_kas_dan_stok_menipis_mengikuti_database(): void
    {
        Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'payment_status' => PaymentStatus::Unpaid,
            'total_amount' => 2000,
        ]);
        Order::factory()->pickedUp()->create([
            'total_amount' => 3000,
            'payment_method' => PaymentMethod::Cash,
            'paid_at' => now(),
        ]);
        Order::factory()->cancelled()->create([
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'total_amount' => 9999,
        ]);

        PaperType::create(['name' => 'Kertas Rendah', 'course' => 'Praktikum Uji', 'stock' => 3, 'min_stock' => 7, 'unit' => 'rim', 'price' => 1000, 'is_active' => true]);
        PaperType::create(['name' => 'Kertas Aman', 'course' => 'Praktikum Uji', 'stock' => 10, 'min_stock' => 2, 'unit' => 'lembar', 'price' => 1000, 'is_active' => true]);
        PaperType::create(['name' => 'Kertas Nonaktif', 'course' => 'Praktikum Uji', 'stock' => 1, 'min_stock' => 5, 'unit' => 'pcs', 'price' => 1000, 'is_active' => false]);

        $response = $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();

        $this->assertSame([
            'received' => 3000.0,
            'pending' => 2000.0,
            'total' => 5000.0,
            'receivedCount' => 1,
            'pendingCount' => 1,
            'receivedPct' => 60,
            'pendingPct' => 40,
        ], $response->viewData('cash'));

        $response
            ->assertSee('Rp 5.000')
            ->assertSee('Rp 3.000 (1 Masuk)')
            ->assertSee('Rp 2.000 (1 COD)')
            ->assertSee('width: 60%', false)
            ->assertSee('width: 40%', false)
            ->assertSee('Kertas Rendah')
            ->assertSee('Kritis (-4 rim)')
            ->assertSee('3 rim')
            ->assertSee('Minimum: 7 rim')
            ->assertSee('width: 43%', false)
            ->assertDontSee('Kertas Aman')
            ->assertDontSee('Kertas Nonaktif');
    }

    public function test_kas_dan_stok_kosong_tanpa_error(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();

        $this->assertSame([
            'received' => 0.0,
            'pending' => 0.0,
            'total' => 0.0,
            'receivedCount' => 0,
            'pendingCount' => 0,
            'receivedPct' => 0,
            'pendingPct' => 0,
        ], $response->viewData('cash'));

        $response
            ->assertSee('Rp 0 (0 Masuk)')
            ->assertSee('Rp 0 (0 COD)')
            ->assertSee('Semua stok di atas batas minimum');
    }

    public function test_tabel_menampilkan_lima_pesanan_terbaru_dari_database(): void
    {
        $paper = PaperType::create([
            'name' => 'Kertas Tabel', 'course' => 'Praktikum Uji',
            'stock' => 100, 'min_stock' => 1,
            'unit' => 'lembar', 'price' => 50000, 'is_active' => true,
        ]);
        $session = PickupSession::create([
            'name' => 'Sesi Pagi', 'slug' => 'pagi',
            'start_time' => '09:00:00', 'end_time' => '11:30:00',
        ]);

        foreach (range(1, 6) as $i) {
            $order = Order::factory()->create([
                'code' => 'HMK-UJI-0'.$i,
                'name' => 'Mahasiswa '.$i,
                'student_id' => '21105120'.$i.'0',
                'total_amount' => 50000,
                'status' => OrderStatus::Ready,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => PaymentMethod::Qris,
                'pickup_date' => now(),
                'pickup_session' => 'pagi',
                'pickup_session_id' => $session->id,
            ]);
            OrderItem::factory()->create([
                'order_id' => $order->id,
                'paper_type_id' => $paper->id,
                'paper_name' => $paper->name,
                'unit' => $paper->unit,
                'quantity' => 1,
            ]);
        }

        $response = $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();

        $response
            ->assertSee('HMK-UJI-06')
            ->assertDontSee('HMK-UJI-01')
            ->assertSee('Mahasiswa 6')
            ->assertSee('Siap Diambil di Loket')
            ->assertSee('Lunas (QRIS)')
            ->assertSee('09:00 – 11:30 WIB')
            ->assertSee('Semua (6)')
            ->assertSee('Perlu Diproses (0)')
            ->assertSee('Siap Diambil (6)')
            ->assertSee('dari total 6 pesanan');

        $this->assertCount(5, $response->viewData('orders'));
        $this->assertSame(6, $response->viewData('orderTotal'));
    }

    public function test_tabel_pesanan_kosong_menampilkan_empty_state(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada pesanan');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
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
}

<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPesananPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_riwayat_merender_semua_status_pesanan(): void
    {
        $user = User::factory()->create();

        foreach (OrderStatus::cases() as $status) {
            Order::factory()->for($user)->create(['status' => $status]);
        }

        $this->actingAs($user)
            ->get(route('riwayat-pesanan'))
            ->assertOk()
            ->assertSee('qr-modal', false)
            ->assertSee('data-qr-payload', false);
    }

    public function test_modal_sukses_checkout_dirender_di_riwayat(): void
    {
        $user = User::factory()->create();
        Order::factory()->for($user)->create();

        $this->actingAs($user)
            ->withSession(['order_created' => true])
            ->get(route('riwayat-pesanan'))
            ->assertOk()
            ->assertSee('order-created-modal', false)
            ->assertSee('Pesanan Berhasil Dibuat!');
    }
}

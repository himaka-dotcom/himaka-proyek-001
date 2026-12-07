<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\PaperTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CekStatusQrModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_modal_qr_menampilkan_data_pesanan_asli(): void
    {
        $this->seed(PaperTypeSeeder::class);

        $order = Order::factory()->withItems(1)->create([
            'name' => 'Muhammad Raditya',
            'student_id' => '2110512034',
        ]);

        $this->withoutVite();

        $this->get(route('orders.lookup', [
            'code' => $order->code,
            'student_id' => $order->student_id,
        ]))
            ->assertOk()
            ->assertSee('data-qr-payload="'.e(route('orders.lookup', [
                'code' => $order->code,
                'student_id' => $order->student_id,
            ])).'"', false)
            ->assertSee('Valid untuk Loket Sekretariat HIMAKA')
            ->assertSee('id="qr-order-code"', false)
            ->assertSee('onclick="toggleQRModal(true)"', false)
            ->assertDontSee('>#PRK-2024-0039<')
            ->assertDontSee('Loket PKM Lt. 2');
    }

    public function test_modal_qr_tetap_tampil_tanpa_pesanan(): void
    {
        $this->withoutVite();

        $this->get(route('orders.lookup'))
            ->assertOk()
            ->assertSee('id="qr-modal"', false)
            ->assertSee('data-qr-payload=""', false);
    }
}

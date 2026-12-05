<?php

namespace Tests\Feature;

use App\Models\PaperType;
use Database\Seeders\PaperCategorySeeder;
use Database\Seeders\PaperTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_menyediakan_paket_a(): void
    {
        $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);

        $package = PaperType::query()->where('code', 'PKT-A01')->first();

        $this->assertNotNull($package);
        $this->assertEqualsWithDelta(50000, (float) $package->price, 0.001);
        $this->assertTrue($package->is_active);
    }

    public function test_checkout_renders_template_content(): void
    {
        $this->withoutVite();

        $html = view('user.checkout.index')->render();
        $this->assertStringContainsString('Penyelesaian Berkas Praktikum', $html);
        $this->assertStringContainsString('Identitas Praktikan', $html);
        $this->assertStringContainsString('Muhammad Raditya', $html);
        $this->assertStringContainsString('2110512034', $html);
        $this->assertStringContainsString('Sesi Pengambilan', $html);
        $this->assertStringContainsString('Sesi Pagi', $html);
        $this->assertStringContainsString('Sesi Siang', $html);
        $this->assertStringContainsString('Metode Pembayaran', $html);
        $this->assertStringContainsString('Bayar Tunai di Loket (COD)', $html);
        $this->assertStringContainsString('Ringkasan Pesanan', $html);
        $this->assertStringContainsString('Konfirmasi &amp; Selesaikan Pesanan', $html);
        $this->assertStringContainsString('id="btn-submit-order"', $html);
        $this->assertStringContainsString('name="session_time"', $html);
        $this->assertStringContainsString('name="payment_method"', $html);
        $this->assertStringContainsString('id="session-selector"', $html);
        $this->assertStringContainsString('id="payment-selector"', $html);
    }
}

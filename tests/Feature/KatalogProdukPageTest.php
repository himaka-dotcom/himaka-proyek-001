<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogProdukPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_katalog_menampilkan_paket_dan_kontrol_interaksi(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertOk();
        $response->assertSee('Katalog Kertas');
        $response->assertSee('Paket A — Bundel Lengkap Kertas Laporan Praktikum');
        $response->assertSee('Paket B — Bundel Hemat Praktikum');
        $response->assertSee('Paket C — Isi Ulang Kop');
        $response->assertSee('Terlaris');
        $response->assertSee('data-filter="bundel"', false);
        $response->assertSee('id="detail-modal"', false);
        $response->assertSee('id="toast-notification"', false);
        $response->assertSee('id="cart-badge"', false);
    }
}

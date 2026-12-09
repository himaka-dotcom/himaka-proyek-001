<?php

namespace Tests\Feature;

use App\Models\PaperType;
use App\Models\User;
use Database\Seeders\PaperCategorySeeder;
use Database\Seeders\PaperTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogProdukPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_controller_hanya_mengirim_paket_aktif_ke_view(): void
    {
        $this->withoutVite();
        $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
        PaperType::create([
            'name' => 'Kertas Arsip Lama',
            'course' => 'Arsip',
            'price' => 1000,
            'is_active' => false,
        ]);

        $this->actingAs(User::factory()->create())
            ->get('/katalog-produk')
            ->assertOk()
            ->assertViewHas('packages', fn ($packages) => $packages->count() === 1
                && $packages->first()->code === 'PKT-A01'
                && $packages->first()->relationLoaded('category'));
    }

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

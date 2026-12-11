<?php

namespace Tests\Feature;

use Database\Seeders\PaperTypeSeeder;
use Database\Seeders\PickupSessionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_page_uses_separate_user_header_and_footer(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);
        $response = $this->get('/detail-produk');

        $response->assertOk();
        $response->assertSee('HIMAKA');
        $response->assertSee('Divisi Akademik');
        $response->assertSee('Katalog Praktikum');
        $response->assertSee('Riwayat Pesanan');
        $response->assertSee('Panduan Format Lab');
        $response->assertSee('Helpdesk WA');
        $response->assertSee('aria-label="Cart"', false);
        $response->assertSee('Jadwal Operasional');
        $response->assertDontSee('Pesan Sekarang / Login');
        $response->assertDontSee('Sistem Operasional Aktif');
    }

    public function test_user_header_punya_tombol_dan_panel_navigasi_mobile(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);
        $response = $this->get('/detail-produk');

        $response->assertOk();
        $response->assertSee('aria-controls="user-mobile-nav"', false);
        $response->assertSee('id="user-mobile-nav"', false);
        $response->assertSee("toggleMobileNav('user-mobile-nav'", false);
    }

    public function test_user_detail_product_page_renders_template_content(): void
    {
        $this->withoutVite();
        $this->seed([PaperTypeSeeder::class, PickupSessionSeeder::class]);
        $response = $this->get('/detail-produk');

        $response->assertOk();
        $response->assertSee('Paket A - Bundel Lengkap Kertas Laporan Praktikum');
        $response->assertSee('Rp 50.000');
        $response->assertSee('Pilih Waktu Pengambilan');
        $response->assertSee('Pagi');
        $response->assertSee('Siang');
        $response->assertSee('09:00');
        $response->assertSee('13:00');
        $response->assertSee('Pesan Sekarang');
        $response->assertSee('Deskripsi Lengkap');
    }
}

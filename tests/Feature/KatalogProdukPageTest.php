<?php

namespace Tests\Feature;

use App\Models\PaperCategory;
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

    public function test_halaman_katalog_menampilkan_paket_aktif_dari_database(): void
    {
        $this->withoutVite();
        $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
        $package = PaperType::query()->where('code', 'PKT-A01')->firstOrFail();

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertOk();
        $response->assertSee('Katalog Produk');
        $response->assertSee('Paket A - Bundel Lengkap Kertas Laporan Praktikum');
        $response->assertSee('Rp 50.000');
        $response->assertSee('Paket Bundel');
        $response->assertSee('Kertas Graf/Logaritmik Presisi A4');
        $response->assertSee('data-category="paket-bundel"', false);
        $response->assertDontSee('Paket B — Bundel Hemat Praktikum');
        $response->assertSee(
            'href="'.route('detail-produk', ['id' => $package->id]).'"',
            false
        );
        $response->assertSee('id="toast-notification"', false);
        $response->assertSee('id="cart-badge"', false);
    }

    public function test_paket_tanpa_kategori_dan_spesifikasi_tetap_terrender(): void
    {
        $this->withoutVite();
        PaperType::create([
            'name' => 'Paket Tanpa Kategori',
            'course' => 'Umum',
            'price' => 5000,
            'is_active' => true,
            'specification' => null,
            'paper_category_id' => null,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertOk();
        $response->assertSee('Paket Tanpa Kategori');
        $response->assertSee('Paket Praktikum');
    }

    public function test_chip_filter_dibangun_dari_kategori_paket_aktif(): void
    {
        $this->withoutVite();
        $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
        // Dibuat setelah seeder: PaperTypeSeeder menonaktifkan semua selain PKT-A01.
        PaperType::create([
            'name' => 'Kertas Gambar A3',
            'course' => 'Gambar Teknik',
            'price' => 15000,
            'code' => 'KRT-G01',
            'paper_category_id' => PaperCategory::where('slug', 'kertas-gambar')->value('id'),
            'is_active' => true,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertSee('data-filter="paket-bundel"', false);
        $response->assertSee('data-filter="kertas-gambar"', false);
    }

    public function test_paket_stok_habis_menampilkan_status_dan_tombol_nonaktif(): void
    {
        $this->withoutVite();
        $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
        PaperType::where('code', 'PKT-A01')->update(['stock' => 0, 'min_stock' => 5]);

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertSee('data-stock="0"', false);
        $response->assertSee('Stok Habis');
        $response->assertSee('type="button" disabled', false);
    }

    public function test_paket_stok_terbatas_menampilkan_status_dan_tombol_aktif(): void
    {
        $this->withoutVite();
        $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
        PaperType::where('code', 'PKT-A01')->update(['stock' => 5, 'min_stock' => 20]);

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertSee('data-stock="5"', false);
        $response->assertSee('Stok Tersisa');
    }

    public function test_empty_state_saat_tidak_ada_paket_aktif(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertSee('Belum ada paket yang dijual');
    }

    public function test_detail_mengarah_ke_halaman_detail_produk_menggunakan_id_produk(): void
    {
        $this->withoutVite();
        $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
        $package = PaperType::query()->where('code', 'PKT-A01')->firstOrFail();

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertSee(
            'href="'.route('detail-produk', ['id' => $package->id]).'"',
            false
        );
        $response->assertDontSee('data-detail=', false);
    }

    public function test_detail_link_memakai_id_produk_masing_masing(): void
    {
        $this->withoutVite();
        $first = PaperType::create([
            'name' => 'Kertas Paket Satu',
            'code' => 'KRT-A01',
            'course' => 'Umum',
            'price' => 50000,
            'is_active' => true,
        ]);
        $second = PaperType::create([
            'name' => 'Kertas Gambar A3',
            'code' => 'KRT-B01',
            'course' => 'Gambar Teknik',
            'price' => 15000,
            'is_active' => true,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

        $response->assertSee(
            'href="'.route('detail-produk', ['id' => $first->id]).'"',
            false
        );
        $response->assertSee(
            'href="'.route('detail-produk', ['id' => $second->id]).'"',
            false
        );
        $response->assertDontSee('/detail-produk/PKT-A01', false);
    }
}

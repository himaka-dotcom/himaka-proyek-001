<?php

namespace Tests\Feature;

use App\Models\PaperType;
use App\Models\PickupSession;
use Database\Seeders\PaperTypeSeeder;
use Database\Seeders\PickupSessionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailProdukViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_harga_detail_produk_diambil_dari_database(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('data-base-price="50000"', false)
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 10.000');
    }

    public function test_perubahan_harga_di_database_ikut_tampil(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);
        PaperType::query()->where('code', 'PKT-A01')->update(['price' => 60000]);

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('data-base-price="60000"', false)
            ->assertSee('Rp 60.000')
            ->assertDontSee('Rp 50.000');
    }

    public function test_tombol_pesan_tetap_menuju_checkout_tanpa_javascript(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);
        $package = PaperType::query()->where('code', 'PKT-A01')->firstOrFail();

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('href="'.route('checkout', ['paper_type_id' => $package->id]).'"', false);
    }

    public function test_tombol_pesan_membawa_id_produk_terpilih(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);
        $package = PaperType::query()->where('code', 'PKT-A01')->firstOrFail();

        $this->get('/detail-produk/'.$package->id)
            ->assertOk()
            ->assertSee('data-paper-type-id="'.$package->id.'"', false);
    }

    public function test_sesi_pengambilan_diambil_dari_database(): void
    {
        $this->withoutVite();
        $this->seed([PaperTypeSeeder::class, PickupSessionSeeder::class]);
        $pagi = PickupSession::query()->where('slug', 'pagi')->firstOrFail();

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('name="pickup_session" type="radio" value="'.$pagi->id.'"', false)
            ->assertSee($pagi->time_range)
            ->assertSee('Sesi Pagi');
    }

    public function test_detail_produk_memakai_paper_type_dari_id(): void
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
            'code' => 'KRT-G01',
            'course' => 'Gambar Teknik',
            'price' => 15000,
            'specification' => 'Kertas kalkir A3',
            'description' => 'Deskripsi produk dari database.',
            'is_active' => true,
        ]);

        $response = $this->get(route('detail-produk', ['id' => $second->id]));

        $response->assertOk();
        $response->assertSee($second->name);
        $response->assertSee('Rp 15.000');
        $response->assertSee($second->description);
        $response->assertSee('data-base-price="15000"', false);
        $response->assertDontSee($first->name);
        $response->assertDontSee('Paket   A');
        $response->assertDontSee('Rp 50.000');
    }

    public function test_detail_produk_memakai_specification_bila_description_kosong(): void
    {
        $this->withoutVite();
        $package = PaperType::create([
            'name' => 'Kertas Tanpa Deskripsi',
            'code' => 'KRT-S01',
            'course' => 'Umum',
            'price' => 12000,
            'specification' => 'Item satu, Item dua',
            'description' => null,
            'is_active' => true,
        ]);

        $this->get(route('detail-produk', ['id' => $package->id]))
            ->assertOk()
            ->assertSee('Item satu, Item dua');
    }

    public function test_detail_produk_tanpa_kategori_dan_spesifikasi_tetap_render_dari_database(): void
    {
        $this->withoutVite();
        $package = PaperType::create([
            'name' => 'Produk Field Kosong',
            'code' => 'KRT-E01',
            'course' => 'Umum',
            'price' => 7500,
            'paper_category_id' => null,
            'specification' => null,
            'description' => null,
            'is_active' => true,
        ]);

        $this->get(route('detail-produk', ['id' => $package->id]))
            ->assertOk()
            ->assertSee('Produk Field Kosong')
            ->assertSee('Rp 7.500');
    }

    public function test_detail_produk_id_tidak_dikenal_dan_inactive_tidak_tampil(): void
    {
        $this->withoutVite();
        $inactive = PaperType::create([
            'name' => 'Produk Nonaktif',
            'code' => 'KRT-X01',
            'course' => 'Umum',
            'price' => 5000,
            'is_active' => false,
        ]);

        $this->get(route('detail-produk', ['id' => 999999]))->assertNotFound();
        $this->get(route('detail-produk', ['id' => $inactive->id]))
            ->assertNotFound()
            ->assertDontSee('Produk Nonaktif');
        $this->get('/detail-produk/bukan-angka')->assertNotFound();
    }

    public function test_detail_produk_tanpa_id_mempertahankan_fallback_legacy(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('Paket A - Bundel Lengkap Kertas Laporan Praktikum')
            ->assertSee('Rp 50.000');
    }

    public function test_deskripsi_lengkap_dari_database_tampil_di_detail_produk(): void
    {
        $this->withoutVite();
        $package = PaperType::create([
            'name' => 'Kertas Deskripsi',
            'code' => 'KRT-D01',
            'course' => 'Umum',
            'price' => 10000,
            'description' => "Baris pertama deskripsi.\nBaris kedua deskripsi.",
            'is_active' => true,
        ]);

        $this->get(route('detail-produk', ['id' => $package->id]))
            ->assertOk()
            ->assertSeeInOrder(['id="product-description"', 'Baris pertama deskripsi.', 'Baris kedua deskripsi.']);
    }

    public function test_detail_produk_tanpa_deskripsi_menampilkan_pesan_kosong(): void
    {
        $this->withoutVite();
        $package = PaperType::create([
            'name' => 'Kertas Tanpa Deskripsi',
            'code' => 'KRT-D02',
            'course' => 'Umum',
            'price' => 10000,
            'specification' => null,
            'description' => null,
            'is_active' => true,
        ]);

        $this->get(route('detail-produk', ['id' => $package->id]))
            ->assertOk()
            ->assertSee('Belum ada deskripsi untuk produk ini.');
    }

    public function test_title_dan_meta_description_produk_di_escape(): void
    {
        $this->withoutVite();
        $name = 'Produk "Uji" <X> & Y';
        $description = 'Deskripsi "Uji" <X> & Y';
        $package = PaperType::create([
            'name' => $name,
            'code' => 'KRT-XSS',
            'course' => 'Umum',
            'price' => 5000,
            'description' => $description,
            'is_active' => true,
        ]);

        $response = $this->get(route('detail-produk', ['id' => $package->id]));

        $response->assertOk();
        $response->assertSee('<title>'.e($name).'</title>', false);
        $response->assertSee('<meta name="description" content="'.e($description).'">', false);
        $response->assertDontSee('<title>'.$name.'</title>', false);
        $response->assertDontSee('content="'.$description.'"', false);
    }
}

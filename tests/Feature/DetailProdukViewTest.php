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

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('href="'.route('checkout').'"', false);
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
}

<?php

namespace Tests\Feature;

use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\User;
use Database\Seeders\PaperTypeSeeder;
use Database\Seeders\PickupSessionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CheckoutViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_menampilkan_data_database_dan_form_post(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $response = $this->get('/checkout');

        $response->assertOk();
        $response->assertSee('action="'.route('orders.store').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('Paket A');
        $response->assertSee('Rp 50.000');
        $response->assertSee('Sesi Pagi');
        $response->assertSee('Sesi Siang');
        $response->assertSee('name="pickup_session_id"', false);
        $response->assertSee('name="payment_method"', false);
        $response->assertSee('name="items[0][paper_type_id]"', false);
        $response->assertSee('name="pickup_date"', false);
        $response->assertSee('id="btn-submit-order"', false);
    }

    public function test_ringkasan_checkout_hanya_sticky_di_desktop(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $response = $this->get('/checkout');

        $response->assertOk();
        $response->assertSee('lg:sticky lg:top-28', false);
        $response->assertDontSee('gap-space-md sticky top-28', false);
    }

    public function test_checkout_tetap_render_bila_paket_nonaktif_dan_order_ditolak_terpisah(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);
        PaperType::query()->where('code', 'PKT-A01')->update(['is_active' => false]);

        $this->get('/checkout')->assertOk();
    }

    public function test_pickup_date_memakai_tanggal_jakarta(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);
        $this->travelTo(Carbon::parse('2026-12-05 18:00:00', 'UTC')); // 2026-12-06 01:00 WIB

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('name="pickup_date" type="hidden" value="2026-12-06"', false);
    }

    public function test_checkout_mengisi_identitas_dari_profil_user_login(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $user = User::factory()->create(['name' => 'Siti Aminah']);
        $user->profile()->create([
            'student_id' => '2310513010',
            'phone' => '081200000001',
            'major' => 'Sistem Informasi (S1)',
            'class_name' => 'SI-2B',
        ]);

        $this->actingAs($user)->get('/checkout')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('2310513010')
            ->assertSee('081200000001')
            ->assertSee('SI-2B');
    }

    public function test_checkout_memakai_kuantitas_dari_query(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $this->get('/checkout?qty=3')
            ->assertOk()
            ->assertSee('name="items[0][quantity]" type="hidden" value="3"', false)
            ->assertSee('Qty: 3')
            ->assertSee('Rp 150.000');
    }

    public function test_checkout_memakai_harga_terbaru_dan_identitas_produk_terpilih(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);
        PaperType::query()->where('code', 'PKT-A01')->update(['price' => 50000]);
        $package = PaperType::query()->create([
            'name' => 'Produk Lain',
            'code' => 'OTHER',
            'course' => 'Uji',
            'price' => 50000,
            'unit' => 'paket',
            'is_active' => true,
        ]);
        $package->update(['price' => 75000]);

        $this->get('/checkout?paper_type_id='.$package->id.'&qty=3')
            ->assertOk()
            ->assertSee($package->name)
            ->assertSee('name="items[0][paper_type_id]" type="hidden" value="'.$package->id.'"', false)
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 225.000');
    }

    public function test_kuantitas_checkout_dijepit_ke_rentang_1_sampai_50(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $this->get('/checkout?qty=999')
            ->assertOk()
            ->assertSee('name="items[0][quantity]" type="hidden" value="50"', false)
            ->assertSee('Rp 2.500.000');

        $this->get('/checkout?qty=0')
            ->assertOk()
            ->assertSee('name="items[0][quantity]" type="hidden" value="1"', false)
            ->assertSee('Rp 50.000');

        $this->get('/checkout?qty=abc')
            ->assertOk()
            ->assertSee('name="items[0][quantity]" type="hidden" value="1"', false);
    }

    /** Badge terlihat = semua `verified` dikurangi yang tersembunyi via style display:none. */
    private function visibleVerified(string $html): int
    {
        return substr_count($html, '">verified<') - substr_count($html, 'display:none">verified<');
    }

    public function test_guest_tidak_melihat_verified_di_identitas(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $response = $this->get('/checkout')->assertOk();

        $this->assertSame(0, $this->visibleVerified($response->getContent()));
    }

    public function test_profil_lengkap_menampilkan_tiga_verified(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $user = User::factory()->create(['name' => 'Siti Aminah']);
        $user->profile()->create([
            'student_id' => '2310513010',
            'major' => 'Sistem Informasi (S1)',
        ]);

        $response = $this->actingAs($user)->get('/checkout')->assertOk();

        $this->assertSame(3, $this->visibleVerified($response->getContent()));
        $response->assertSee('data-expected="Siti Aminah"', false);
        $response->assertSee('data-expected="2310513010"', false);
        $response->assertSee('name="name" type="text" value="Siti Aminah" readonly', false);
        $response->assertSee('name="student_id" type="text" value="2310513010" readonly', false);
    }

    public function test_profil_parsial_hanya_nama_yang_verified(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $user = User::factory()->create(['name' => 'Budi']);

        $response = $this->actingAs($user)->get('/checkout')->assertOk();

        $this->assertSame(1, $this->visibleVerified($response->getContent()));
        $response->assertSee('Teknik Informatika (S1)'); // fallback tampil, tanpa badge
    }

    public function test_guest_mendapat_input_nama_dan_nim_yang_bisa_diisi(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $response = $this->get('/checkout')->assertOk();

        $response->assertSee('name="name" type="text" value=""', false);
        $response->assertSee('name="student_id" type="text" value=""', false);
        $response->assertDontSee('readonly', false);
    }

    public function test_nim_kosong_pada_profil_tetap_bisa_diisi(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $user = User::factory()->create(['name' => 'Budi']);

        $response = $this->actingAs($user)->get('/checkout')->assertOk();

        $response->assertSee('name="name" type="text" value="Budi" readonly', false);
        $response->assertDontSee('name="student_id" type="text" value="" readonly', false);
    }

    public function test_checkout_menampilkan_sesi_terpilih_sebagai_read_only(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);
        $pagi = PickupSession::query()->where('slug', 'pagi')->firstOrFail();

        $this->get('/checkout?session='.$pagi->id)
            ->assertOk()
            ->assertSee('name="pickup_session_id" type="hidden" value="'.$pagi->id.'"', false)
            ->assertSee($pagi->time_range)
            ->assertSee('Ubah')
            ->assertDontSee('id="session-selector"', false);
    }

    public function test_checkout_langsung_tetap_menampilkan_selector_sesi(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('id="session-selector"', false)
            ->assertSee('Sesi Pagi')
            ->assertSee('Sesi Siang')
            ->assertDontSee('name="pickup_session_id" type="hidden"', false);
    }

    public function test_checkout_mengabaikan_sesi_tidak_valid_atau_nonaktif(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);
        $pagi = PickupSession::query()->where('slug', 'pagi')->firstOrFail();

        $this->get('/checkout?session=999999')
            ->assertOk()
            ->assertSee('id="session-selector"', false)
            ->assertDontSee('name="pickup_session_id" type="hidden"', false);

        $pagi->update(['is_active' => false]);

        $this->get('/checkout?session='.$pagi->id)
            ->assertOk()
            ->assertSee('id="session-selector"', false)
            ->assertDontSee('name="pickup_session_id" type="hidden"', false);
    }
}

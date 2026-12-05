<?php

namespace Tests\Feature;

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
}

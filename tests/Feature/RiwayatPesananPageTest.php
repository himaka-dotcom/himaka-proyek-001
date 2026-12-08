<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPesananPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_riwayat_merender_semua_status_pesanan(): void
    {
        $user = User::factory()->create();

        foreach (OrderStatus::cases() as $status) {
            Order::factory()->for($user)->create(['status' => $status]);
        }

        $this->withoutVite();

        $this->actingAs($user)
            ->get(route('riwayat-pesanan'))
            ->assertOk()
            ->assertSee('qr-modal', false)
            ->assertSee('data-qr-payload', false);
    }

    public function test_modal_sukses_checkout_dirender_di_riwayat(): void
    {
        $user = User::factory()->create();
        Order::factory()->for($user)->create();

        $this->withoutVite();

        $this->actingAs($user)
            ->withSession(['order_created' => true])
            ->get(route('riwayat-pesanan'))
            ->assertOk()
            ->assertSee('order-created-modal', false)
            ->assertSee('Pesanan Berhasil Dibuat!');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/riwayat-pesanan')->assertRedirect('/login');
    }

    public function test_hanya_menampilkan_pesanan_milik_sendiri(): void
    {
        $user = User::factory()->create();
        Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'HMK-PUNYA1',
            'student_id' => '2110512034',
        ]);
        Order::factory()->create([
            'user_id' => User::factory()->create()->id,
            'code' => 'HMK-PUNYA2',
            'student_id' => '2110519999',
        ]);

        $this->withoutVite();

        $this->actingAs($user)->get('/riwayat-pesanan')
            ->assertOk()
            ->assertSee('HMK-PUNYA1')
            ->assertDontSee('HMK-PUNYA2');
    }

    public function test_pesanan_guest_dengan_nim_sama_muncul_sebagai_fallback(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['student_id' => '2310513010']);

        // Checkout guest (tanpa user_id) dengan NIM sama -> milik user ini.
        Order::factory()->create([
            'user_id' => null,
            'code' => 'HMK-GUEST',
            'student_id' => '2310513010',
        ]);
        // Checkout guest dengan NIM lain -> bukan milik user ini.
        Order::factory()->create([
            'user_id' => null,
            'code' => 'HMK-ORANG',
            'student_id' => '9999999999',
        ]);

        $this->withoutVite();

        $this->actingAs($user)->get('/riwayat-pesanan')
            ->assertOk()
            ->assertSee('HMK-GUEST')
            ->assertDontSee('HMK-ORANG');
    }

    public function test_tanpa_profil_nim_tidak_menarik_pesanan_guest_lain(): void
    {
        $user = User::factory()->create();
        Order::factory()->create([
            'user_id' => null,
            'code' => 'HMK-GUEST',
            'student_id' => '2310513010',
        ]);

        $this->withoutVite();

        // Tanpa NIM di profil, fallback dimatikan: tidak ada pesanan yang bocor.
        $this->actingAs($user)->get('/riwayat-pesanan')
            ->assertOk()
            ->assertDontSee('HMK-GUEST');
    }

    public function test_kartu_status_dan_tiket_menampilkan_detail_pesanan(): void
    {
        $user = User::factory()->create();
        Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'HMK-READY1',
            'name' => 'Siti Aminah',
            'student_id' => '2110512034',
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Paid,
            'pickup_date' => '2026-12-10',
        ]);

        $this->withoutVite();

        $response = $this->actingAs($user)->get('/riwayat-pesanan');

        $response->assertOk()
            ->assertSee('HMK-READY1')
            ->assertSee('Siap Diambil di Loket')
            ->assertSee('Lunas')
            ->assertSee('10 Dec 2026')
            ->assertSee('Lihat Tiket')
            ->assertSee(
                route('orders.lookup', ['code' => 'HMK-READY1', 'student_id' => '2110512034'])
            );
    }

    public function test_pesanan_dibatalkan_menampilkan_alasan(): void
    {
        $user = User::factory()->create();
        Order::factory()->cancelled()->create([
            'user_id' => $user->id,
            'code' => 'HMK-BATAL',
            'cancelled_reason' => 'Berkas belum lengkap',
        ]);

        $this->withoutVite();

        $this->actingAs($user)->get('/riwayat-pesanan')
            ->assertOk()
            ->assertSee('HMK-BATAL')
            ->assertSee('Dibatalkan')
            ->assertSee('Berkas belum lengkap');
    }

    public function test_empty_state_muncul_ketika_belum_ada_pesanan(): void
    {
        $user = User::factory()->create();

        $this->withoutVite();

        $this->actingAs($user)->get('/riwayat-pesanan')
            ->assertOk()
            ->assertSee('Belum ada pesanan')
            ->assertSee('Pesan Sekarang')
            ->assertSee(route('detail-produk'), false)
            ->assertDontSee('Lihat Tiket');
    }

    public function test_halaman_read_only_tanpa_form_atau_aksi_mutasi(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'HMK-READON',
        ]);

        $this->withoutVite();

        $response = $this->actingAs($user)->get('/riwayat-pesanan');

        $response->assertOk();
        // Tidak ada form sama sekali (header/footer user juga tanpa form).
        $response->assertDontSee('<form', false);
        // Tidak ada endpoint mutasi admin yang ditautkan.
        $response->assertDontSee(route('orders.status', $order), false);
        $response->assertDontSee(route('orders.payment', $order), false);
        $response->assertDontSee(route('orders.handover', $order), false);
    }

    public function test_judul_halaman_bukan_salinan_detail_produk(): void
    {
        $user = User::factory()->create();

        $this->withoutVite();

        $this->actingAs($user)->get('/riwayat-pesanan')
            ->assertOk()
            ->assertSee('Riwayat Pesanan — HIMAKA Logistik')
            ->assertDontSee('Paket A — Bundel Lengkap Kertas Laporan Praktikum');
    }
}
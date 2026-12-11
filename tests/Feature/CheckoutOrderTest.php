<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CheckoutOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_menyimpan_order_item_dan_sesi(): void
    {
        [$session, $type] = $this->fixtures();

        $response = $this->post(route('orders.store'), $this->payload($session, $type));

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.lookup', [
            'code' => $order->code,
            'student_id' => $order->student_id,
        ]));
        $response->assertSessionMissing('order_created');

        $this->assertSame('pagi', $order->pickup_session);
        $this->assertSame($session->id, $order->pickup_session_id);
        $this->assertSame('cash', $order->payment_method->value);
        $this->assertSame('IF-4A', $order->class_name);
        $this->assertSame('Titip teman', $order->notes);
        $this->assertNull($order->user_id);
        $this->assertEqualsWithDelta(50000, (float) $order->total_amount, 0.001);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'paper_type_id' => $type->id,
            'quantity' => 1,
            'unit_price' => 50000,
        ]);
    }

    public function test_pickup_date_memakai_tanggal_jakarta_saat_submit_bukan_saat_render(): void
    {
        [$session, $type] = $this->fixtures();

        $this->travelTo(Carbon::parse('2026-12-06 00:30:00', 'UTC')); // 07:30 WIB

        $this->post(route('orders.store'), $this->payload($session, $type, [
            'pickup_date' => '2026-12-05', // nilai basi dari form yang dibuka kemarin
        ]))->assertSessionHasNoErrors();

        $this->assertSame('2026-12-06', Order::query()->firstOrFail()->pickup_date->toDateString());
    }

    public function test_halaman_tiket_menampilkan_order_asli(): void
    {
        [$session, $type] = $this->fixtures();
        $this->post(route('orders.store'), $this->payload($session, $type));
        $order = Order::query()->firstOrFail();

        $this->withoutVite();
        $this->get(route('orders.lookup', [
            'code' => $order->code,
            'student_id' => $order->student_id,
        ]))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Muhammad Raditya')
            ->assertSee('Rp 50.000')
            ->assertDontSee('Faris Rizky Ramadhan');
    }

    public function test_modal_sukses_hanya_muncul_sekali_setelah_order_dibuat(): void
    {
        [$session, $type] = $this->fixtures();
        $user = User::factory()->create();
        $this->withoutVite();

        $this->actingAs($user)
            ->followingRedirects()
            ->post(route('orders.store'), $this->payload($session, $type))
            ->assertOk()
            ->assertSee('Pesanan Berhasil Dibuat!')
            ->assertSee('order-created-modal', false);

        // Flash sudah terpakai: refresh halaman tidak menampilkan modal lagi.
        $this->actingAs($user)
            ->get(route('riwayat-pesanan'))
            ->assertOk()
            ->assertDontSee('Pesanan Berhasil Dibuat!');
    }

    public function test_form_lookup_mengirim_kode_dan_nim(): void
    {
        $this->withoutVite();
        $this->get(route('orders.lookup'))
            ->assertOk()
            ->assertSee('action="'.route('orders.lookup').'"', false)
            ->assertSee('name="code"', false)
            ->assertSee('name="student_id"', false);
    }

    public function test_user_login_tercatat_sebagai_pemilik_order(): void
    {
        [$session, $type] = $this->fixtures();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('orders.store'), $this->payload($session, $type));

        $this->assertSame($user->id, Order::query()->firstOrFail()->user_id);
    }

    public function test_submit_ulang_dengan_idempotency_key_sama_tidak_menggandakan_order(): void
    {
        [$session, $type] = $this->fixtures();
        $payload = $this->payload($session, $type, [
            'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
        ]);

        $this->post(route('orders.store'), $payload);
        $this->post(route('orders.store'), $payload);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_endpoint_order_dibatasi_rate_limit(): void
    {
        // Guest di test tidak mengirim cookie sesi, jadi id sesinya berganti tiap
        // request; user login memberi kunci limiter yang stabil.
        $user = User::factory()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post(route('orders.store'), []);
        }

        $this->actingAs($user)->post(route('orders.store'), [])->assertStatus(429);
    }

    public function test_menolak_sesi_yang_tidak_aktif(): void
    {
        [$session, $type] = $this->fixtures();
        $session->update(['is_active' => false]);

        $this->post(route('orders.store'), $this->payload($session, $type))
            ->assertSessionHasErrors('pickup_session_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_menolak_metode_pembayaran_tidak_dikenal(): void
    {
        [$session, $type] = $this->fixtures();

        $this->post(route('orders.store'), $this->payload($session, $type, [
            'payment_method' => 'bitcoin',
        ]))->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_menerima_kuantitas_sampai_batas_detail_produk(): void
    {
        [$session, $type] = $this->fixtures();

        $this->post(route('orders.store'), $this->payload($session, $type, [
            'items' => [
                ['paper_type_id' => $type->id, 'quantity' => 50],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('order_items', ['quantity' => 50]);
    }

    public function test_menolak_kuantitas_di_atas_batas_detail_produk(): void
    {
        [$session, $type] = $this->fixtures();

        $this->post(route('orders.store'), $this->payload($session, $type, [
            'items' => [
                ['paper_type_id' => $type->id, 'quantity' => 51],
            ],
        ]))->assertSessionHasErrors('items.0.quantity');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_limiter_order_memakai_identitas_sesi_dengan_backstop_ip(): void
    {
        $limiter = RateLimiter::limiter('orders');

        $this->assertNotNull($limiter);

        $limitFor = function (string $sessionId) use ($limiter): array {
            $session = app('session.store');
            $session->setId($sessionId);

            $request = Request::create('/pesanan', 'POST');
            $request->setLaravelSession($session);

            return $limiter($request);
        };

        $first = $limitFor(str_repeat('a', 40));
        $second = $limitFor(str_repeat('b', 40));
        $again = $limitFor(str_repeat('a', 40));

        $this->assertSame($first[0]->key, $again[0]->key);
        $this->assertNotSame($first[0]->key, $second[0]->key);
        $this->assertSame($first[1]->key, $second[1]->key);
    }

    public function test_guest_tanpa_cookie_tetap_dibatasi_per_ip(): void
    {
        // Guest di test tidak membawa cookie sesi, jadi kunci sesi berganti tiap
        // request; backstop IP harus tetap menahan banjir tanpa cookie.
        for ($i = 0; $i < 60; $i++) {
            $this->post(route('orders.store'), []);
        }

        $this->post(route('orders.store'), [])->assertStatus(429);
    }

    private function fixtures(): array
    {
        $session = PickupSession::create([
            'name' => 'Sesi Pagi',
            'slug' => 'pagi',
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'is_active' => true,
        ]);

        $type = PaperType::create([
            'name' => 'Paket A',
            'code' => 'PKT-A01',
            'course' => 'Semua Praktikum',
            'specification' => '50 lbr Graf',
            'price' => 50000,
            'unit' => 'paket',
            'is_active' => true,
        ]);

        return [$session, $type];
    }

    private function payload(PickupSession $session, PaperType $type, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Muhammad Raditya',
            'student_id' => '2110512034',
            'contact' => '081289123456',
            'class_name' => 'IF-4A',
            'pickup_date' => now()->toDateString(),
            'pickup_session_id' => $session->id,
            'payment_method' => 'cash',
            'notes' => 'Titip teman',
            'items' => [
                ['paper_type_id' => $type->id, 'quantity' => 1],
            ],
        ], $overrides);
    }
}

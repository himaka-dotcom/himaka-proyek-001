<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_dari_form_manual(): void
    {
        $this->get(route('pesanan.manual'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_tidak_boleh_membuka_atau_mengirim_form_manual(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('pesanan.manual'))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('orders.manual.store'), [])
            ->assertForbidden();
    }

    public function test_semua_role_admin_boleh_membuka_form_manual(): void
    {
        foreach ([
            UserRole::SuperAdmin,
            UserRole::Admin,
            UserRole::Secretary,
            UserRole::Treasurer,
        ] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('pesanan.manual'))
                ->assertOk();
        }
    }

    public function test_form_manual_menampilkan_paket_dan_sesi_aktif(): void
    {
        $activePaper = $this->paperType(['name' => 'Paket Aktif Uji']);
        $inactivePaper = $this->paperType([
            'name' => 'Paket Nonaktif Uji',
            'is_active' => false,
        ]);

        $activeSession = $this->pickupSession([
            'name' => 'Sesi Pagi Uji',
            'slug' => 'pagi-uji',
        ]);
        $inactiveSession = $this->pickupSession([
            'name' => 'Sesi Malam Uji',
            'slug' => 'malam-uji',
            'is_active' => false,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('pesanan.manual'))
            ->assertOk()
            ->assertSee('Buat Pesanan Manual')
            ->assertSee($activePaper->name)
            ->assertSee($activeSession->name)
            ->assertDontSee($inactivePaper->name)
            ->assertDontSee($inactiveSession->name)
            ->assertSee('name="name"', false)
            ->assertSee('name="student_id"', false)
            ->assertSee('name="pickup_session_id"', false)
            ->assertSee('name="quantity"', false);
    }

    public function test_admin_bisa_membuat_pesanan_manual(): void
    {
        $paper = $this->paperType();
        $session = $this->pickupSession();

        $user = User::factory()->create(['role' => UserRole::Secretary]);

        $this->actingAs($user)
            ->post(route('orders.manual.store'), $this->payload($session))
            ->assertRedirect(route('pesanan'))
            ->assertSessionHas('status');

        $order = Order::query()->latest('id')->firstOrFail();

        $this->assertSame('Budi Santoso', $order->name);
        $this->assertSame('2210512001', $order->student_id);
        $this->assertSame('081234567890', $order->contact);
        $this->assertSame(now()->addDay()->toDateString(), $order->pickup_date->toDateString());
        $this->assertSame('Pesanan manual uji.', $order->notes);
        $this->assertCount(1, $order->items);
        $this->assertSame(2, $order->items->first()->quantity);
        $this->assertSame($paper->id, $order->items->first()->paper_type_id);
    }

    public function test_pesanan_manual_menyimpan_created_by(): void
    {
        $this->paperType();
        $session = $this->pickupSession();

        $user = User::factory()->admin()->create();

        $order = $this->createManualOrder($user, $session);

        $this->assertSame($user->id, $order->created_by);
    }

    public function test_pesanan_manual_menyimpan_sesi_pengambilan(): void
    {
        $this->paperType();
        $session = $this->pickupSession();

        $order = $this->createManualOrder(User::factory()->admin()->create(), $session);

        $this->assertSame($session->id, $order->pickup_session_id);
        $this->assertSame($session->slug, $order->pickup_session);
    }

    public function test_total_pesanan_manual_dihitung_dari_harga_database(): void
    {
        $paper = $this->paperType(['price' => 7500.50]);
        $session = $this->pickupSession();

        $order = $this->createManualOrder(
            User::factory()->admin()->create(),
            $session,
            ['quantity' => 2]
        );

        $this->assertEqualsWithDelta(15001.00, (float) $order->total_amount, 0.001);
        $this->assertEqualsWithDelta(7500.50, (float) $order->items->first()->unit_price, 0.001);
    }

    public function test_pesanan_manual_memakai_status_dan_pembayaran_default(): void
    {
        $this->paperType();
        $session = $this->pickupSession();

        $order = $this->createManualOrder(User::factory()->admin()->create(), $session);

        $this->assertSame(OrderStatus::Ordered, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
    }

    public function test_validasi_field_wajib_pesanan_manual(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('orders.manual.store'), [])
            ->assertSessionHasErrors([
                'name',
                'student_id',
                'pickup_date',
                'pickup_session_id',
                'quantity',
            ]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pickup_session_tidak_dikenal_ditolak(): void
    {
        $this->paperType();
        $session = $this->pickupSession();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('orders.manual.store'), $this->payload($session, [
                'pickup_session_id' => 999999,
            ]))
            ->assertSessionHasErrors('pickup_session_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_quantity_tidak_valid_ditolak(): void
    {
        $this->paperType();
        $session = $this->pickupSession();

        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('orders.manual.store'), $this->payload($session, ['quantity' => 0]))
            ->assertSessionHasErrors('quantity');

        $this->actingAs($user)
            ->post(route('orders.manual.store'), $this->payload($session, ['quantity' => 51]))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_tamu_tidak_bisa_post_pesanan_manual(): void
    {
        $this->post(route('orders.manual.store'), [])
            ->assertRedirect(route('login'));
    }

    public function test_submit_ulang_manual_dengan_idempotency_key_sama_tidak_menggandakan_order(): void
    {
        $this->paperType();
        $session = $this->pickupSession();
        $user = User::factory()->admin()->create();
        $payload = $this->payload($session, [
            'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
        ]);

        $this->actingAs($user)->post(route('orders.manual.store'), $payload)
            ->assertSessionHas('status', fn (string $status) => str_contains($status, 'berhasil dibuat'));
        $this->actingAs($user)->post(route('orders.manual.store'), $payload)
            ->assertSessionHas('status', fn (string $status) => str_contains($status, 'sudah pernah dibuat'));

        $this->assertDatabaseCount('orders', 1);
    }

    private function createManualOrder(User $user, PickupSession $session, array $overrides = []): Order
    {
        $this->actingAs($user)
            ->post(route('orders.manual.store'), $this->payload($session, $overrides))
            ->assertRedirect(route('pesanan'))
            ->assertSessionHas('status');

        return Order::query()->latest('id')->firstOrFail();
    }

    private function payload(PickupSession $session, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'student_id' => '2210512001',
            'contact' => '081234567890',
            'pickup_date' => now()->addDay()->toDateString(),
            'pickup_session_id' => $session->id,
            'quantity' => 2,
            'notes' => 'Pesanan manual uji.',
        ], $overrides);
    }

    private function paperType(array $overrides = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Paket A Uji',
            'course' => 'Bundel Praktikum',
            'price' => 50000,
            'unit' => 'paket',
            'is_active' => true,
        ], $overrides));
    }

    private function pickupSession(array $overrides = []): PickupSession
    {
        return PickupSession::create(array_merge([
            'name' => 'Sesi Pagi',
            'slug' => 'pagi',
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'capacity' => 40,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }
}

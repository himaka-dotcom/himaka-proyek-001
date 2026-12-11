<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\User;
use App\Services\CreateOrder;
use App\Services\OrderAdmin;
use App\Services\StockAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_baru_langsung_punya_status_dan_payment_default(): void
    {
        $type = $this->paperType();

        $order = app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 2],
        ]));

        $this->assertSame(OrderStatus::Ordered, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertTrue($order->relationLoaded('items'));
        $this->assertTrue($order->items->first()->relationLoaded('paperType'));
    }

    /** Regresi D2: dulu fatal "Attempt to read property value on null". */
    public function test_order_baru_langsung_bisa_diproses(): void
    {
        $type = $this->paperType();

        $order = app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 1],
        ]));

        $printed = app(OrderAdmin::class)->updateStatus($order, OrderStatus::Printed);

        $this->assertSame(OrderStatus::Printed, $printed->status);
    }

    /** Regresi D4: 7500.50 tidak boleh terpotong jadi 7500. */
    public function test_harga_dari_database_dan_desimal_tidak_terpotong(): void
    {
        $type = $this->paperType(['price' => 7500.50]);

        $order = app(CreateOrder::class)->handle($this->payload([
            // unit_price dari input harus DIABAIKAN
            ['paper_type_id' => $type->id, 'quantity' => 3, 'unit_price' => 1],
        ]));

        $item = $order->items->first();

        $this->assertEqualsWithDelta(7500.50, (float) $item->unit_price, 0.001);
        $this->assertEqualsWithDelta(22501.50, $order->total, 0.001);
    }

    public function test_item_jenis_sama_digabung(): void
    {
        $type = $this->paperType();

        $order = app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 2],
            ['paper_type_id' => $type->id, 'quantity' => 3],
        ]));

        $this->assertCount(1, $order->items);
        $this->assertSame(5, $order->items->first()->quantity);
    }

    public function test_produk_dihapus_di_tengah_transaksi_ditolak_dengan_pesan_bersih(): void
    {
        $type = $this->paperType();
        $orderItemInserted = false;

        DB::connection()->beforeExecuting(function (string $query) use ($type, &$orderItemInserted): void {
            if ($orderItemInserted || ! str_starts_with(trim($query), 'insert into')) {
                return;
            }

            if (! str_contains(str_replace('"', '', $query), 'order_items')) {
                return;
            }

            $orderItemInserted = true;
            DB::table('paper_types')->where('id', $type->id)->delete();
        });

        $this->expectException(OrderRuleViolation::class);
        $this->expectExceptionMessage('Ada jenis kertas yang tidak tersedia.');

        app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 1],
        ]));
    }

    public function test_tolak_jenis_kertas_nonaktif(): void
    {
        $type = $this->paperType(['is_active' => false]);

        $this->expectException(OrderRuleViolation::class);

        app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 1],
        ]));
    }

    public function test_produk_baru_dapat_restock_order_snapshot_stok_ready_dan_nonaktif(): void
    {
        $admin = User::factory()->admin()->create();
        $paper = $this->paperType([
            'name' => 'Produk Baru Uji',
            'course' => 'Praktikum Produk',
            'specification' => 'Spesifikasi Produk',
            'price' => 12500,
            'unit' => 'paket',
            'stock' => 0,
            'is_active' => true,
        ]);

        app(StockAdmin::class)->adjust(
            $paper,
            StockMovementType::In,
            3,
            'Stok awal',
            $admin,
        );

        $this->assertSame(3, $paper->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $paper->id,
            'type' => 'in',
            'quantity' => 3,
            'stock_before' => 0,
            'stock_after' => 3,
            'note' => 'Stok awal',
            'created_by' => $admin->id,
        ]);

        $order = app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $paper->id, 'quantity' => 1],
        ], ['name' => 'Mahasiswa Uji']));

        $item = $order->items->firstOrFail();

        $this->assertSame('Produk Baru Uji', $item->paper_name);
        $this->assertSame('Praktikum Produk', $item->course);
        $this->assertSame('Spesifikasi Produk', $item->paper_specification);
        $this->assertSame('paket', $item->unit);
        $this->assertSame('12500.00', $item->unit_price);
        $this->assertSame('12500.00', $order->total_amount);
        $this->assertSame(3, $paper->fresh()->stock);

        app(OrderAdmin::class)->updateStatus($order, OrderStatus::Printed);
        $this->assertSame(3, $paper->fresh()->stock);

        app(OrderAdmin::class)->updateStatus($order->fresh(), OrderStatus::Ready);
        $this->assertSame(2, $paper->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $paper->id,
            'type' => 'out',
            'quantity' => -1,
            'stock_before' => 3,
            'stock_after' => 2,
            'reference' => $order->code,
        ]);

        $paper->update(['is_active' => false]);

        try {
            app(CreateOrder::class)->handle($this->payload([
                ['paper_type_id' => $paper->id, 'quantity' => 1],
            ]));
            $this->fail('Produk nonaktif seharusnya menolak pesanan baru.');
        } catch (OrderRuleViolation) {
            // Pesanan lama tetap ada; hanya pesanan baru yang diblokir.
        }
    }

    public function test_tolak_quantity_nol(): void
    {
        $type = $this->paperType();

        $this->expectException(OrderRuleViolation::class);

        app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 0],
        ]));
    }

    public function test_kode_pesanan_unik_dan_berformat_hmk(): void
    {
        $type = $this->paperType();

        $order = app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 1],
        ]));

        $this->assertMatchesRegularExpression('/^HMK-[A-HJ-NP-Z2-9]{6}$/', $order->code);
    }

    public function test_tolak_sesi_pengambilan_tidak_dikenal(): void
    {
        $type = $this->paperType();

        $this->expectException(OrderRuleViolation::class);
        $this->expectExceptionMessage('Sesi pengambilan tidak tersedia.');

        app(CreateOrder::class)->handle($this->payload(
            [['paper_type_id' => $type->id, 'quantity' => 1]],
            ['pickup_session_id' => 999999],
        ));
    }

    public function test_tolak_sesi_pengambilan_nonaktif(): void
    {
        $type = $this->paperType();
        $session = PickupSession::create([
            'name' => 'Sesi Nonaktif',
            'slug' => 'nonaktif',
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'is_active' => false,
        ]);

        $this->expectException(OrderRuleViolation::class);
        $this->expectExceptionMessage('Sesi pengambilan tidak tersedia.');

        app(CreateOrder::class)->handle($this->payload(
            [['paper_type_id' => $type->id, 'quantity' => 1]],
            ['pickup_session_id' => $session->id],
        ));
    }

    public function test_order_tanpa_sesi_pengambilan_tetap_boleh(): void
    {
        $type = $this->paperType();

        $order = app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 1],
        ]));

        $this->assertNull($order->pickup_session_id);
    }

    public function test_idempotency_key_milik_siswa_lain_ditolak(): void
    {
        $type = $this->paperType();

        Order::factory()->create([
            'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
            'student_id' => '1111111111',
            'user_id' => null,
        ]);

        $this->expectException(OrderRuleViolation::class);
        $this->expectExceptionMessage('Kunci idempotensi sudah dipakai pesanan lain.');

        app(CreateOrder::class)->handle($this->payload(
            [['paper_type_id' => $type->id, 'quantity' => 1]],
            [
                'student_id' => '2222222222',
                'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
            ],
        ));
    }

    public function test_idempotency_key_sama_dari_pemilik_sama_mengembalikan_order_lama(): void
    {
        $type = $this->paperType();
        $payload = $this->payload(
            [['paper_type_id' => $type->id, 'quantity' => 1]],
            ['idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7'],
        );

        $first = app(CreateOrder::class)->handle($payload);
        $second = app(CreateOrder::class)->handle($payload);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_kode_pesanan_bentrok_diulang_dengan_kode_baru(): void
    {
        $type = $this->paperType();
        Order::factory()->create(['code' => 'HMK-DUPLIKAT']);

        $service = new class extends CreateOrder
        {
            private array $codes = ['HMK-DUPLIKAT', 'HMK-UNIK01'];

            protected function generateCode(): string
            {
                return array_shift($this->codes);
            }
        };

        $order = $service->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 1],
        ]));

        $this->assertSame('HMK-UNIK01', $order->code);
        $this->assertDatabaseCount('orders', 2);
    }

    private function paperType(array $overrides = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Kertas '.Str::upper(Str::random(5)),
            'course' => 'Praktikum '.Str::upper(Str::random(3)),
            'price' => 5000,
            'is_active' => true,
        ], $overrides));
    }

    private function payload(array $items, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'student_id' => '2210512001',
            'contact' => '081234567890',
            'pickup_date' => now()->addDay()->toDateString(),
            'notes' => null,
            'items' => $items,
        ], $overrides);
    }
}

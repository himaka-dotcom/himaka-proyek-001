<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderRuleViolation;
use App\Models\PaperType;
use App\Services\CreateOrder;
use App\Services\OrderAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_tolak_jenis_kertas_nonaktif(): void
    {
        $type = $this->paperType(['is_active' => false]);

        $this->expectException(OrderRuleViolation::class);

        app(CreateOrder::class)->handle($this->payload([
            ['paper_type_id' => $type->id, 'quantity' => 1],
        ]));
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

<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Database\Seeders\OrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_seeder_membuat_20_pesanan_lengkap(): void
    {
        $this->seed(OrderSeeder::class);

        $this->assertSame(20, Order::count());
        $this->assertSame(20, Order::query()->distinct()->count('code'));
        $this->assertSame(20, Order::query()->has('items')->count());

        // total_amount tersimpan harus sama dengan jumlah item.
        $expected = OrderItem::query()->get()
            ->sum(fn ($item) => $item->quantity * (float) $item->unit_price);
        $this->assertEqualsWithDelta($expected, (float) Order::sum('total_amount'), 0.001);

        // Aturan status: yang sudah diambil pasti lunas, yang batal tidak lunas.
        $this->assertSame(0, Order::query()
            ->where('status', OrderStatus::PickedUp->value)
            ->where('payment_status', '!=', PaymentStatus::Paid->value)
            ->count());
        $this->assertSame(0, Order::query()
            ->where('status', OrderStatus::Cancelled->value)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->count());
    }

    public function test_order_seeder_idempoten(): void
    {
        $this->seed(OrderSeeder::class);
        $this->seed(OrderSeeder::class);

        $this->assertSame(20, Order::count());
        $this->assertSame(20, OrderItem::query()->distinct()->count('order_id'));
    }
}

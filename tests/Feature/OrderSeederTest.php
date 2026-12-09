<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use Database\Seeders\OrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_seeder_tidak_membuat_pesanan_demo(): void
    {
        $this->seed(OrderSeeder::class);

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
    }

    public function test_order_seeder_idempoten(): void
    {
        $this->seed(OrderSeeder::class);
        $this->seed(OrderSeeder::class);

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
    }
}

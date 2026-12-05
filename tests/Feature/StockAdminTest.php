<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\StockMovement;
use App\Services\StockAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_menghitung_kebutuhan_cetak_dari_order_ordered_dan_printed(): void
    {
        $paper = $this->paper(['stock' => 10]);

        $this->item(OrderStatus::Ordered, $paper, 5);
        $this->item(OrderStatus::Printed, $paper, 2);
        $this->item(OrderStatus::Ready, $paper, 100);
        $this->item(OrderStatus::Cancelled, $paper, 100);

        $row = app(StockAdmin::class)->overview()['paperTypes']->firstWhere('id', $paper->id);

        $this->assertSame(7, (int) $row->needed);
    }

    public function test_overview_menghitung_kpi(): void
    {
        $low = $this->paper(['stock' => 4, 'min_stock' => 5, 'price' => 1000]);
        $this->paper(['name' => 'Kertas Aman', 'stock' => 10, 'min_stock' => 2, 'price' => 500, 'is_active' => false]);

        $this->item(OrderStatus::Ordered, $low, 10);

        $kpi = app(StockAdmin::class)->overview()['kpi'];

        $this->assertSame(10, $kpi['needed']);
        $this->assertSame(6, $kpi['deficit']);          // 10 dibutuhkan - 4 stok
        $this->assertSame(1, $kpi['deficitTypes']);
        $this->assertSame(2, $kpi['totalTypes']);
        $this->assertSame(1, $kpi['activeTypes']);
        $this->assertSame(9000.0, $kpi['inventoryValue']); // 4*1000 + 10*500
        $this->assertSame(1, $kpi['queueOrders']);
        $this->assertSame(1, $kpi['activeOrders']);
        $this->assertSame('Belum ada audit', $kpi['lastAudit']);
    }

    public function test_overview_menampilkan_audit_terakhir(): void
    {
        $paper = $this->paper();

        StockMovement::create([
            'paper_type_id' => $paper->id,
            'type' => StockMovementType::In,
            'quantity' => 1,
            'stock_before' => 0,
            'stock_after' => 1,
            'created_by' => null,
        ]);

        $this->assertNotSame('Belum ada audit', app(StockAdmin::class)->overview()['kpi']['lastAudit']);
    }

    private function paper(array $attributes = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Kertas Uji',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'is_active' => true,
        ], $attributes));
    }

    private function item(OrderStatus $status, PaperType $paper, int $quantity): OrderItem
    {
        $order = Order::factory()->create(['status' => $status]);

        return OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => $quantity,
        ]);
    }
}

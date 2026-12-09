<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\StockMovement;
use App\Models\User;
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

    public function test_restock_menambah_stok_dan_mencatat_mutasi(): void
    {
        $user = User::factory()->admin()->create();
        $paper = $this->paper(['stock' => 10]);

        $movement = app(StockAdmin::class)->adjust($paper, StockMovementType::In, 5, 'Nota #1', $user);

        $this->assertSame(15, $paper->fresh()->stock);
        $this->assertSame(StockMovementType::In, $movement->type);
        $this->assertSame(5, $movement->quantity);
        $this->assertSame(10, $movement->stock_before);
        $this->assertSame(15, $movement->stock_after);
        $this->assertSame('Nota #1', $movement->note);
        $this->assertSame($user->id, $movement->created_by);
    }

    public function test_opname_menimpa_stok_dan_mencatat_selisih_bertanda(): void
    {
        $paper = $this->paper(['stock' => 10]);

        $movement = app(StockAdmin::class)->adjust($paper, StockMovementType::Adjustment, 7, null, null);

        $this->assertSame(7, $paper->fresh()->stock);
        $this->assertSame(-3, $movement->quantity);
        $this->assertSame(10, $movement->stock_before);
        $this->assertSame(7, $movement->stock_after);
    }

    public function test_produk_baru_restock_dan_opname_dari_stok_awal_nol(): void
    {
        $paper = $this->paper(['stock' => 0]);
        $stock = app(StockAdmin::class);

        $restock = $stock->adjust($paper, StockMovementType::In, 3, 'Stok awal', null);

        $this->assertSame(3, $paper->fresh()->stock);
        $this->assertSame(StockMovementType::In, $restock->type);
        $this->assertSame(3, $restock->quantity);
        $this->assertSame(0, $restock->stock_before);
        $this->assertSame(3, $restock->stock_after);

        $opname = $stock->adjust($paper->fresh(), StockMovementType::Adjustment, 1, 'Koreksi hitung', null);

        $this->assertSame(1, $paper->fresh()->stock);
        $this->assertSame(StockMovementType::Adjustment, $opname->type);
        $this->assertSame(-2, $opname->quantity);
        $this->assertSame(3, $opname->stock_before);
        $this->assertSame(1, $opname->stock_after);
    }

    public function test_out_mengurangi_stok_dan_mencatat_mutasi_bertanda(): void
    {
        $user = User::factory()->admin()->create();
        $paper = $this->paper(['stock' => 10]);

        $movement = app(StockAdmin::class)->adjust($paper, StockMovementType::Out, 4, 'Rusak tercecer', $user);

        $this->assertSame(6, $paper->fresh()->stock);
        $this->assertSame(StockMovementType::Out, $movement->type);
        $this->assertSame(-4, $movement->quantity);
        $this->assertSame(10, $movement->stock_before);
        $this->assertSame(6, $movement->stock_after);
        $this->assertSame($user->id, $movement->created_by);
    }

    public function test_out_dengan_stok_kurang_ditolak_dan_tidak_menulis_apa_pun(): void
    {
        $paper = $this->paper(['stock' => 2]);

        try {
            app(StockAdmin::class)->adjust($paper, StockMovementType::Out, 5, null, null);
            $this->fail('Seharusnya melempar OrderRuleViolation.');
        } catch (OrderRuleViolation $e) {
            // lanjut assert
        }

        $this->assertSame(2, $paper->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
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

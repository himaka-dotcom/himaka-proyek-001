<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\OrderRuleViolation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Services\OrderAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockDeductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaksi_printed_ke_ready_mengurangi_stok_semua_item(): void
    {
        $a = $this->paper(['name' => 'Kertas A', 'stock' => 10]);
        $b = $this->paper(['name' => 'Kertas B', 'stock' => 5]);
        $order = $this->orderWithItems(OrderStatus::Printed, [
            [$a->id, 3],
            [$b->id, 2],
        ]);

        app(OrderAdmin::class)->updateStatus($order, OrderStatus::Ready);

        $this->assertSame(7, $a->fresh()->stock);
        $this->assertSame(3, $b->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $a->id,
            'type' => 'out',
            'quantity' => -3,
            'stock_before' => 10,
            'stock_after' => 7,
            'reference' => $order->code,
        ]);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_stok_kurang_transisi_gagal_dan_semua_rollback(): void
    {
        $paper = $this->paper(['stock' => 2]);
        $order = $this->orderWithItems(OrderStatus::Printed, [[$paper->id, 5]]);

        try {
            app(OrderAdmin::class)->updateStatus($order, OrderStatus::Ready);
            $this->fail('Seharusnya melempar OrderRuleViolation.');
        } catch (OrderRuleViolation $e) {
            // lanjut assert
        }

        $this->assertSame(OrderStatus::Printed, $order->fresh()->status);
        $this->assertSame(2, $paper->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_pembatalan_dari_ordered_tidak_menulis_mutasi(): void
    {
        $paper = $this->paper(['stock' => 10]);
        $order = $this->orderWithItems(OrderStatus::Ordered, [[$paper->id, 4]]);

        app(OrderAdmin::class)->updateStatus($order, OrderStatus::Cancelled, null, 'Coba batal.');

        $this->assertSame(10, $paper->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transisi_tidak_bisa_dulang_dan_stok_terpotong_satu_kali(): void
    {
        $paper = $this->paper(['stock' => 10]);
        $order = $this->orderWithItems(OrderStatus::Printed, [[$paper->id, 3]]);

        $admin = app(OrderAdmin::class);
        $admin->updateStatus($order, OrderStatus::Ready);

        try {
            $admin->updateStatus($order->refresh(), OrderStatus::Ready);
            $this->fail('Transisi ulang seharusnya ditolak peta NEXT.');
        } catch (OrderRuleViolation $e) {
            // lanjut assert
        }

        $this->assertSame(7, $paper->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_kebutuhan_cetak_tidak_double_count_setelah_deduksi(): void
    {
        $paper = $this->paper(['stock' => 10]);
        $order = $this->orderWithItems(OrderStatus::Printed, [[$paper->id, 3]]);

        app(OrderAdmin::class)->updateStatus($order, OrderStatus::Ready);

        $row = app(\App\Services\StockAdmin::class)->overview()['paperTypes']
            ->firstWhere('id', $paper->id);

        $this->assertSame(7, (int) $row->stock);   // stok sudah berkurang
        $this->assertSame(0, (int) $row->needed);  // ready tidak dihitung -> tidak dobel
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

    private function orderWithItems(OrderStatus $status, array $pairs): Order
    {
        $order = Order::factory()->create(['status' => $status]);

        foreach ($pairs as [$typeId, $qty]) {
            OrderItem::create([
                'order_id' => $order->id,
                'paper_type_id' => $typeId,
                'quantity' => $qty,
                'unit_price' => 1000,
            ]);
        }

        return $order;
    }
}
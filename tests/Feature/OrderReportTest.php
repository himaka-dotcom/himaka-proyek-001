<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Services\OrderReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_paper_type_mengecualikan_pesanan_batal(): void
    {
        $a = $this->paperType('Kertas A', 'Praktikum A', 5000);
        $b = $this->paperType('Kertas B', 'Praktikum B', 7500.50);

        $paid = $this->order(OrderStatus::PickedUp, PaymentStatus::Paid);
        $this->item($paid, $a, 2);
        $this->item($paid, $b, 2);

        $unpaid = $this->order(OrderStatus::Ordered, PaymentStatus::Unpaid);
        $this->item($unpaid, $b, 1);

        $cancelled = $this->order(OrderStatus::Cancelled, PaymentStatus::Unpaid);
        $this->item($cancelled, $a, 99);

        $rows = app(OrderReport::class)->perPaperType()->keyBy('name');

        $this->assertSame(2, (int) $rows['Kertas A']->total_quantity);
        $this->assertSame(3, (int) $rows['Kertas B']->total_quantity);
        $this->assertEqualsWithDelta(10000.00, (float) $rows['Kertas A']->total_amount, 0.001);
        $this->assertEqualsWithDelta(22501.50, (float) $rows['Kertas B']->total_amount, 0.001);
    }

    /** Regresi D4: dulu (int) memotong 0,50. */
    public function test_money_menghitung_desimal_dengan_benar(): void
    {
        $a = $this->paperType('Kertas A', 'Praktikum A', 5000);
        $b = $this->paperType('Kertas B', 'Praktikum B', 7500.50);

        $paid = $this->order(OrderStatus::PickedUp, PaymentStatus::Paid);
        $this->item($paid, $a, 2);
        $this->item($paid, $b, 2);

        $unpaid = $this->order(OrderStatus::Ordered, PaymentStatus::Unpaid);
        $this->item($unpaid, $b, 1);

        $this->order(OrderStatus::Cancelled, PaymentStatus::Unpaid)
            ->items()->create([
                'paper_type_id' => $a->id,
                'quantity' => 99,
                'unit_price' => $a->price,
            ]);

        $money = app(OrderReport::class)->money();

        $this->assertEqualsWithDelta(32501.50, $money['expected'], 0.001);
        $this->assertEqualsWithDelta(25001.00, $money['paid'], 0.001);
        $this->assertEqualsWithDelta(7500.50, $money['unpaid'], 0.001);
    }

    public function test_export_recap_aman_dari_csv_injection(): void
    {
        $type = $this->paperType('=cmd|calc', 'Praktikum X', 5000);
        $order = $this->order(OrderStatus::Ordered, PaymentStatus::Unpaid);
        $this->item($order, $type, 1);

        $response = app(OrderReport::class)->exportRecap();

        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString("'=cmd|calc", $csv);
    }

    private function paperType(string $name, string $course, float $price): PaperType
    {
        return PaperType::create([
            'name' => $name,
            'course' => $course,
            'price' => $price,
            'is_active' => true,
        ]);
    }

    private function order(OrderStatus $status, PaymentStatus $payment): Order
    {
        return Order::factory()->create([
            'status' => $status,
            'payment_status' => $payment,
        ]);
    }

    private function item(Order $order, PaperType $type, int $quantity): OrderItem
    {
        return OrderItem::create([
            'order_id' => $order->id,
            'paper_type_id' => $type->id,
            'quantity' => $quantity,
            'unit_price' => $type->price,
        ]);
    }
}

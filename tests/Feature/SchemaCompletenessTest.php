<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderPayment;
use App\Models\OrderStatusHistory;
use App\Models\PaperCategory;
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\CreateOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_fase_2_tersedia(): void
    {
        foreach ([
            'paper_categories',
            'pickup_sessions',
            'user_profiles',
            'order_status_histories',
            'order_payments',
            'order_files',
            'stock_movements',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} belum ada.");
        }
    }

    public function test_kolom_yang_dipakai_ui_tersedia(): void
    {
        $this->assertTrue(Schema::hasColumns('orders', [
            'user_id',
            'class_name',
            'pickup_session',
            'pickup_session_id',
            'rack_number',
            'queue_number',
            'payment_method',
            'paid_at',
            'printed_at',
            'ready_at',
            'picked_up_at',
            'cancelled_at',
            'cancelled_reason',
            'total_amount',
            'idempotency_key',
            'created_by',
            'updated_by',
        ]));

        $this->assertTrue(Schema::hasColumns('paper_types', [
            'paper_category_id',
            'code',
            'specification',
            'unit',
            'sheets_per_unit',
            'stock',
            'min_stock',
            'description',
        ]));

        $this->assertTrue(Schema::hasColumns('order_items', [
            'paper_name',
            'course',
            'paper_specification',
            'unit',
        ]));
    }

    public function test_relasi_dan_cast_model_baru(): void
    {
        $category = PaperCategory::create([
            'name' => 'Kertas Praktikum',
            'slug' => 'kertas-praktikum',
            'is_active' => true,
        ]);

        $session = PickupSession::create([
            'name' => 'Sesi Pagi',
            'slug' => 'pagi',
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $profile = UserProfile::create([
            'user_id' => $user->id,
            'student_id' => '2110512999',
            'phone' => '081200000000',
            'is_active' => true,
        ]);

        $type = PaperType::create([
            'paper_category_id' => $category->id,
            'name' => 'Kertas Graf A4',
            'code' => 'KGT-GRAF-A4',
            'course' => 'Fisdas',
            'specification' => 'HVS 80gsm',
            'price' => 500,
            'unit' => 'lembar',
            'sheets_per_unit' => 50,
            'stock' => 10,
            'min_stock' => 20,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $user->id,
            'code' => 'HMK-SCHEMA',
            'name' => $user->name,
            'student_id' => '2110512999',
            'pickup_date' => now()->addDay()->toDateString(),
            'pickup_session_id' => $session->id,
            'pickup_session' => 'pagi',
            'total_amount' => 0,
        ]);

        $order->items()->create([
            'paper_type_id' => $type->id,
            'paper_name' => $type->name,
            'course' => $type->course,
            'quantity' => 2,
            'unit' => 'lembar',
            'unit_price' => $type->price,
        ]);

        $history = OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => 'ordered',
            'to_status' => 'printed',
            'changed_by' => $user->id,
        ]);

        $payment = OrderPayment::create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Cash,
            'status' => PaymentRecordStatus::Paid,
            'amount' => 1000,
            'paid_at' => now(),
            'received_by' => $user->id,
        ]);

        $file = OrderFile::create([
            'order_id' => $order->id,
            'uploaded_by' => $user->id,
            'kind' => 'print_file',
            'original_filename' => 'laporan.pdf',
            'stored_path' => 'orders/laporan.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
        ]);

        $movement = StockMovement::create([
            'paper_type_id' => $type->id,
            'type' => StockMovementType::Out,
            'quantity' => -2,
            'stock_before' => 10,
            'stock_after' => 8,
            'reference' => $order->code,
        ]);

        $this->assertSame($category->id, $type->category->id);
        $this->assertTrue($type->is_low_stock);
        $this->assertSame($user->id, $profile->user->id);
        $this->assertSame($session->id, $order->pickupSession->id);
        $this->assertSame('pagi', $order->pickup_session);
        $this->assertSame($type->name, $order->items->first()->paper_name);
        $this->assertSame(1000.0, $order->total);
        $this->assertSame('printed', $history->to_status->value);
        $this->assertSame(PaymentMethod::Cash, $payment->method);
        $this->assertSame('laporan.pdf', $file->original_filename);
        $this->assertSame(StockMovementType::Out, $movement->type);
    }

    public function test_create_order_mengisi_snapshot_dan_total_tersimpan(): void
    {
        $type = PaperType::create([
            'name' => 'Kertas Snapshot',
            'code' => 'KGT-SNAPSHOT',
            'course' => 'Praktikum Snapshot',
            'specification' => 'Spesifikasi Snapshot',
            'price' => 2500.50,
            'unit' => 'lembar',
            'is_active' => true,
        ]);

        $order = app(CreateOrder::class)->handle([
            'name' => 'Budi Santoso',
            'student_id' => '2210512001',
            'contact' => '081234567890',
            'pickup_date' => now()->addDay()->toDateString(),
            'pickup_session' => 'pagi',
            'notes' => null,
            'items' => [
                ['paper_type_id' => $type->id, 'quantity' => 2],
            ],
        ]);

        $item = $order->items->first();

        $this->assertSame($type->name, $item->paper_name);
        $this->assertSame($type->course, $item->course);
        $this->assertSame($type->specification, $item->paper_specification);
        $this->assertSame('lembar', $item->unit);
        $this->assertEqualsWithDelta(5001.00, (float) $order->total_amount, 0.001);
        $this->assertEqualsWithDelta(5001.00, $order->total, 0.001);
    }
}

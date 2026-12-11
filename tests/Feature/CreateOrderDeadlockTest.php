<?php

namespace Tests\Feature;

use App\Models\PaperType;
use App\Services\CreateOrder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreateOrderDeadlockTest extends TestCase
{
    // RefreshDatabase membungkus test dalam transaksi, sehingga DB::transaction
    // di service menjadi savepoint dan Laravel sengaja tidak me-retry deadlock.
    // Migrasi penuh membuat transaksi service benar-benar top-level.
    use DatabaseMigrations;

    public function test_transaksi_diulang_setelah_deadlock(): void
    {
        $type = PaperType::create([
            'name' => 'Kertas Deadlock',
            'course' => 'Praktikum Uji',
            'price' => 5000,
            'is_active' => true,
        ]);
        $insertAttempts = 0;

        DB::connection()->beforeExecuting(function (string $query) use (&$insertAttempts): void {
            if (! str_starts_with(trim($query), 'insert into') || ! str_contains($query, 'orders')) {
                return;
            }

            $insertAttempts++;

            if ($insertAttempts === 1) {
                throw new QueryException(
                    'sqlite',
                    'insert into orders',
                    [],
                    new \PDOException('Deadlock found when trying to get lock'),
                );
            }
        });

        $order = app(CreateOrder::class)->handle([
            'name' => 'Budi Santoso',
            'student_id' => '2210512001',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                ['paper_type_id' => $type->id, 'quantity' => 1],
            ],
        ]);

        $this->assertNotNull($order->id);
        $this->assertGreaterThanOrEqual(2, $insertAttempts);
    }
}

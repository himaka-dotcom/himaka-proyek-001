<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_kode_order_harus_unik(): void
    {
        Order::factory()->create(['code' => 'HMK-DUPLIKAT']);

        $this->expectException(UniqueConstraintViolationException::class);

        Order::factory()->create(['code' => 'HMK-DUPLIKAT']);
    }

    public function test_jenis_kertas_tidak_boleh_ganda_dalam_satu_order(): void
    {
        $order = Order::factory()->create();
        $type = $this->paperType();

        OrderItem::create([
            'order_id' => $order->id,
            'paper_type_id' => $type->id,
            'quantity' => 1,
            'unit_price' => $type->price,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        OrderItem::create([
            'order_id' => $order->id,
            'paper_type_id' => $type->id,
            'quantity' => 2,
            'unit_price' => $type->price,
        ]);
    }

    public function test_hapus_order_menghapus_semua_item(): void
    {
        $order = Order::factory()->create();
        $type = $this->paperType();

        OrderItem::create([
            'order_id' => $order->id,
            'paper_type_id' => $type->id,
            'quantity' => 1,
            'unit_price' => $type->price,
        ]);

        $order->delete();

        $this->assertDatabaseMissing('order_items', ['order_id' => $order->id]);
    }

    public function test_jenis_kertas_yang_dipakai_tidak_bisa_dihapus(): void
    {
        $order = Order::factory()->create();
        $type = $this->paperType();

        OrderItem::create([
            'order_id' => $order->id,
            'paper_type_id' => $type->id,
            'quantity' => 1,
            'unit_price' => $type->price,
        ]);

        $this->expectException(QueryException::class);

        $type->delete(); // FK restrictOnDelete
    }

    /**
     * Mendokumentasikan akar D2: default DB ADA, tapi Eloquent tidak
     * menghidrasinya setelah INSERT tanpa refresh().
     */
    public function test_database_memberi_default_status_dan_payment(): void
    {
        DB::table('orders')->insert([
            'code' => 'HMK-DEFAULT',
            'name' => 'Tes Default',
            'student_id' => '2210512099',
            'pickup_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('orders')->where('code', 'HMK-DEFAULT')->first();

        $this->assertSame('ordered', $row->status);
        $this->assertSame('unpaid', $row->payment_status);
    }

    /** D5: user baru tidak boleh otomatis admin. */
    public function test_default_role_user_bukan_admin(): void
    {
        $user = User::factory()->create();

        $this->assertSame(UserRole::Student, $user->role);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'student']);

        DB::table('users')->insert([
            'name' => 'User Default',
            'email' => 'default@example.test',
            'password' => bcrypt('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(
            'student',
            DB::table('users')->where('email', 'default@example.test')->value('role')
        );
    }

    private function paperType(): PaperType
    {
        return PaperType::create([
            'name' => 'Kertas '.uniqid(),
            'course' => 'Praktikum',
            'price' => 5000,
            'is_active' => true,
        ]);
    }
}

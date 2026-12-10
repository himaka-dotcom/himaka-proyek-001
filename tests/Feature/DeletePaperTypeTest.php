<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeletePaperTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_tombol_hapus_produk_render_untuk_admin_dan_sekretaris(): void
    {
        $paper = $this->paper(['name' => 'Produk Hapus']);

        foreach (['superAdmin', 'admin', 'secretary'] as $factoryState) {
            $this->actingAs(User::factory()->{$factoryState}()->create())
                ->get('/stok')
                ->assertOk()
                ->assertSee('Hapus')
                ->assertSee('action="'.route('stok.paper-types.destroy', $paper->id).'"', false)
                ->assertSee('name="_method" value="DELETE"', false)
                ->assertSee('name="_token"', false);
        }
    }

    public function test_tombol_hapus_produk_tidak_render_untuk_role_lain(): void
    {
        $paper = $this->paper();
        $route = route('stok.paper-types.destroy', $paper->id);

        $this->actingAs(User::factory()->treasurer()->create())
            ->get('/stok')
            ->assertOk()
            ->assertDontSee($route, false);

        $this->actingAs(User::factory()->create())
            ->get('/stok')
            ->assertForbidden(); // Staf dasar tidak boleh mengakses halaman Stok.
    }

    public function test_form_hapus_produk_confirmation_dan_csrf(): void
    {
        $this->paper(['name' => 'Produk & Kertas']);

        $html = $this->actingAs(User::factory()->admin()->create())
            ->get('/stok')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('onsubmit="return confirm(this.dataset.confirm)"', $html);
        $this->assertStringContainsString('data-confirm="Hapus produk Produk &amp; Kertas?', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="_method" value="DELETE"', $html);
        $this->assertStringContainsString('aria-label="Hapus produk Produk &amp; Kertas"', $html);
        $this->assertStringNotContainsString('</form><form', str_replace("\n", '', $html));
    }

    public function test_admin_menghapus_produk_bersih_tanpa_mengubah_history(): void
    {
        $paper = $this->paper(['name' => 'Produk Bersih', 'code' => 'PRODUK-BERSIH']);
        $otherPaper = $this->paper(['name' => 'Produk Lain']);
        $order = Order::factory()->create(['total_amount' => 1234]);
        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $otherPaper->id,
            'quantity' => 2,
            'unit_price' => 1000,
            'paper_name' => 'Snapshot Lain',
            'course' => 'Praktikum Lain',
            'paper_specification' => 'Snapshot',
            'unit' => 'lembar',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertRedirect()
            ->assertSessionHas('status', 'Produk Produk Bersih dihapus.')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('paper_types', ['id' => $paper->id]);
        $this->assertDatabaseHas('paper_types', ['id' => $otherPaper->id]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame('1234.00', $order->fresh()->total_amount);
        $this->assertSame('1000.00', $orderItem->fresh()->unit_price);
        $this->assertSame(2, $orderItem->fresh()->quantity);
        $this->assertSame('Snapshot Lain', $orderItem->fresh()->paper_name);
    }

    public function test_hapus_produk_dengan_order_item_ditolak(): void
    {
        $paper = $this->paper(['name' => 'Produk Berpesanan']);
        $order = Order::factory()->create(['total_amount' => 1234]);
        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => 2,
            'unit_price' => 1000,
            'paper_name' => 'Snapshot Lama',
            'course' => 'Praktikum Lama',
            'paper_specification' => 'Snapshot',
            'unit' => 'lembar',
        ]);

        $orderTotalBefore = $order->fresh()->total_amount;
        $orderItemBefore = $orderItem->fresh()->toArray();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertRedirect()
            ->assertSessionHasErrors('paper_type');

        $this->assertDatabaseHas('paper_types', ['id' => $paper->id]);
        $this->assertDatabaseHas('order_items', ['id' => $orderItem->id, 'paper_type_id' => $paper->id]);
        $this->assertSame($orderTotalBefore, $order->fresh()->total_amount);
        $this->assertSame($orderItemBefore, $orderItem->fresh()->toArray());
    }

    public function test_hapus_produk_ditolak_bersih_bila_riwayat_muncul_antara_check_dan_delete(): void
    {
        $paper = $this->paper();
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create();
        $hooked = false;

        DB::connection()->beforeExecuting(function (string $query) use ($paper, $order, &$hooked): void {
            if ($hooked || ! str_starts_with(trim($query), 'delete from')) {
                return;
            }

            if (! str_contains(str_replace('"', '', $query), 'paper_types')) {
                return;
            }

            $hooked = true;
            OrderItem::factory()->create([
                'order_id' => $order->id,
                'paper_type_id' => $paper->id,
                'quantity' => 1,
                'unit_price' => 1000,
                'paper_name' => 'Produk Baru Saja Dipesan',
                'course' => 'Praktikum Uji',
                'paper_specification' => null,
                'unit' => 'lembar',
            ]);
        });

        $this->actingAs($admin)
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertRedirect()
            ->assertSessionHasErrors('paper_type');

        $this->assertDatabaseHas('paper_types', ['id' => $paper->id]);
    }

    public function test_hapus_produk_dengan_stock_movement_ditolak(): void
    {
        $paper = $this->paper();
        $admin = User::factory()->admin()->create();
        $movement = StockMovement::create([
            'paper_type_id' => $paper->id,
            'type' => 'in',
            'quantity' => 1,
            'stock_before' => 0,
            'stock_after' => 1,
            'note' => 'test',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertRedirect()
            ->assertSessionHasErrors('paper_type');

        $this->assertDatabaseHas('paper_types', ['id' => $paper->id]);
        $this->assertDatabaseHas('stock_movements', ['id' => $movement->id, 'paper_type_id' => $paper->id]);
    }

    public function test_hapus_produk_stok_positif_ditolak(): void
    {
        $paper = $this->paper(['stock' => 1]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertRedirect()
            ->assertSessionHasErrors('paper_type');

        $this->assertDatabaseHas('paper_types', ['id' => $paper->id, 'stock' => 1]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_hapus_produk_pkt_a01_ditolak(): void
    {
        $paper = $this->paper(['code' => 'PKT-A01', 'name' => 'Paket A']);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertRedirect()
            ->assertSessionHasErrors('paper_type');

        $this->assertDatabaseHas('paper_types', ['id' => $paper->id, 'code' => 'PKT-A01']);
    }

    public function test_hapus_produk_role(): void
    {
        foreach (['superAdmin', 'admin', 'secretary'] as $factoryState) {
            $paper = $this->paper(['name' => 'Produk Role '.$factoryState]);

            $this->actingAs(User::factory()->{$factoryState}()->create())
                ->delete(route('stok.paper-types.destroy', $paper->id))
                ->assertRedirect()
                ->assertSessionHasNoErrors();

            $this->assertDatabaseMissing('paper_types', ['id' => $paper->id]);
        }

        foreach (['treasurer', 'create'] as $factoryState) {
            $paper = $this->paper(['name' => 'Produk Terlarang '.$factoryState]);
            $user = $factoryState === 'create'
                ? User::factory()->create()
                : User::factory()->{$factoryState}()->create();

            $this->actingAs($user)
                ->delete(route('stok.paper-types.destroy', $paper->id))
                ->assertForbidden();

            $this->assertDatabaseHas('paper_types', ['id' => $paper->id]);
        }

        $paper = $this->paper(['name' => 'Produk Guest']);
        $this->app['auth']->guard()->forgetUser();

        $this->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('paper_types', ['id' => $paper->id]);
    }

    public function test_hapus_produk_menghapus_gambar_products_terkait(): void
    {
        Storage::fake('public');
        $path = 'products/produk.jpg';
        Storage::disk('public')->put($path, 'image');
        Storage::disk('public')->put('products/other.jpg', 'other');
        $paper = $this->paper(['image_path' => $path]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists('products/other.jpg');
    }

    public function test_hapus_produk_menghapus_gambar_hanya_bila_tidak_dipakai_produk_lain(): void
    {
        Storage::fake('public');
        $path = 'products/shared.jpg';
        Storage::disk('public')->put($path, 'shared');
        $paper = $this->paper(['name' => 'Produk Satu', 'image_path' => $path]);
        $otherPaper = $this->paper(['name' => 'Produk Dua', 'image_path' => $path]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists($path);
        $this->assertDatabaseMissing('paper_types', ['id' => $paper->id]);
        $this->assertDatabaseHas('paper_types', ['id' => $otherPaper->id, 'image_path' => $path]);
    }

    public function test_hapus_produk_tidak_menghapus_file_di_luar_products(): void
    {
        Storage::fake('public');
        $paper = $this->paper(['image_path' => 'public/produk.jpg']);
        Storage::disk('public')->put('public/produk.jpg', 'image');

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists('public/produk.jpg');
    }

    public function test_hapus_produk_tidak_menghapus_path_tidak_aman(): void
    {
        Storage::fake('public');
        $paper = $this->paper(['image_path' => 'products/../produk.jpg']);
        Storage::disk('public')->put('produk.jpg', 'image');

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists('produk.jpg');
    }

    public function test_rejected_delete_meninggalkan_gambar(): void
    {
        Storage::fake('public');
        $path = 'products/keep.jpg';
        Storage::disk('public')->put($path, 'image');
        $paper = $this->paper(['image_path' => $path, 'stock' => 1]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertSessionHasErrors('paper_type');

        Storage::disk('public')->assertExists($path);
        $this->assertDatabaseHas('paper_types', ['id' => $paper->id, 'image_path' => $path]);
    }

    public function test_gagal_cleanup_gambar_tidak_membuat_delete_produk_gagal(): void
    {
        $paper = $this->paper(['image_path' => 'products/produk.jpg']);

        $disk = \Mockery::mock();
        $disk->shouldReceive('delete')->once()->with('products/produk.jpg')->andReturn(false);
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);
        Log::shouldReceive('warning')->once();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('stok.paper-types.destroy', $paper->id))
            ->assertSessionHas('status', "Produk {$paper->name} dihapus.")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('paper_types', ['id' => $paper->id]);
    }

    private function paper(array $attributes = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Produk Uji',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'stock' => 0,
            'min_stock' => 0,
            'is_active' => true,
        ], $attributes));
    }
}

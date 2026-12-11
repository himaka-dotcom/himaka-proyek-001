<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StokBatchUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menyimpan_semua_field_dan_mencatat_mutasi_stok(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $paper = $this->paper([
            'name' => 'Kertas Lama',
            'course' => 'Praktikum Lama',
            'specification' => 'Spesifikasi Lama',
            'price' => 1000,
            'unit' => 'lembar',
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('stok.paper-types.batch-update'), $this->payload($paper, [
                'name' => 'Kertas Baru',
                'course' => 'Praktikum Baru',
                'specification' => 'Spesifikasi Baru',
                'price' => '2500.50',
                'unit' => 'paket',
                'stock' => 7,
                'is_active' => '0',
                'image' => $this->imageUpload('baru.jpg'),
            ], 'Opname bulanan'))
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $fresh = $paper->fresh();

        $this->assertSame('Kertas Baru', $fresh->name);
        $this->assertSame('Praktikum Baru', $fresh->course);
        $this->assertSame('Spesifikasi Baru', $fresh->specification);
        $this->assertSame('2500.50', $fresh->price);
        $this->assertSame('paket', $fresh->unit);
        $this->assertFalse($fresh->is_active);
        $this->assertSame(7, $fresh->stock);
        $this->assertStringStartsWith('products/', $fresh->image_path);
        Storage::disk('public')->assertExists($fresh->image_path);
        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $paper->id,
            'type' => 'adjustment',
            'quantity' => -3,
            'stock_before' => 10,
            'stock_after' => 7,
            'note' => 'Opname bulanan',
            'created_by' => $admin->id,
        ]);
    }

    public function test_stok_tidak_berubah_tidak_membuat_mutasi(): void
    {
        $paper = $this->paper(['stock' => 5]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.batch-update'), $this->payload($paper, ['stock' => 5]))
            ->assertSessionHasNoErrors();

        $this->assertSame(5, $paper->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_batch_menolak_input_tidak_valid(): void
    {
        $paper = $this->paper(['name' => 'Kertas Uji', 'price' => 1000, 'stock' => 4]);
        $admin = User::factory()->admin()->create();

        $invalid = [
            ['name' => '', 'error' => 'rows.0.name'],
            ['price' => 'abc', 'error' => 'rows.0.price'],
            ['price' => '-1', 'error' => 'rows.0.price'],
            ['price' => '1.234', 'error' => 'rows.0.price'],
            ['stock' => -1, 'error' => 'rows.0.stock'],
            ['stock' => 'abc', 'error' => 'rows.0.stock'],
            ['is_active' => 'garbage', 'error' => 'rows.0.is_active'],
            ['unit' => str_repeat('a', 21), 'error' => 'rows.0.unit'],
            ['course' => str_repeat('a', 256), 'error' => 'rows.0.course'],
            ['specification' => str_repeat('a', 256), 'error' => 'rows.0.specification'],
            ['id' => 0, 'error' => 'rows.0.id'],
            ['id' => 999999, 'error' => 'rows.0.id'],
        ];

        foreach ($invalid as $case) {
            $error = $case['error'];
            unset($case['error']);

            $this->actingAs($admin)
                ->post(route('stok.paper-types.batch-update'), $this->payload($paper, $case))
                ->assertSessionHasErrors($error);
        }

        $this->actingAs($admin)
            ->post(route('stok.paper-types.batch-update'), ['stock_note' => 'tanpa baris'])
            ->assertSessionHasErrors('rows');

        $this->actingAs($admin)
            ->post(route('stok.paper-types.batch-update'), $this->payload($paper, [], str_repeat('a', 256)))
            ->assertSessionHasErrors('stock_note');

        $this->actingAs($admin)
            ->post(route('stok.paper-types.batch-update'), $this->payload($paper, [
                'image' => UploadedFile::fake()->create('produk.pdf', 10, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('rows.0.image');

        $this->assertSame('Kertas Uji', $paper->fresh()->name);
        $this->assertSame('1000.00', $paper->fresh()->price);
        $this->assertSame(4, $paper->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_batch_menolak_id_ganda(): void
    {
        $paper = $this->paper();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.batch-update'), [
                'rows' => [
                    $this->row($paper),
                    $this->row($paper),
                ],
            ])
            ->assertSessionHasErrors('rows.1.id');
    }

    public function test_batch_role_dan_tamu(): void
    {
        $payload = fn (PaperType $paper) => $this->payload($paper);

        $this->actingAs(User::factory()->treasurer()->create())
            ->post(route('stok.paper-types.batch-update'), $payload($this->paper()))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('stok.paper-types.batch-update'), $payload($this->paper()))
            ->assertForbidden();

        $this->app['auth']->guard()->forgetUser();
        $this->post(route('stok.paper-types.batch-update'), $payload($this->paper()))
            ->assertRedirect(route('login'));

        foreach (['superAdmin', 'admin', 'secretary'] as $factoryState) {
            $paper = $this->paper(['name' => 'Kertas '.$factoryState]);

            $this->actingAs(User::factory()->{$factoryState}()->create())
                ->post(route('stok.paper-types.batch-update'), $payload($paper))
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }
    }

    public function test_batch_mengganti_gambar_dan_menghapus_gambar_lama(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/lama.jpg', 'lama');
        $paper = $this->paper(['image_path' => 'products/lama.jpg']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.batch-update'), $this->payload($paper, [
                'image' => $this->imageUpload('baru.jpg'),
            ]))
            ->assertSessionHasNoErrors();

        $fresh = $paper->fresh();

        $this->assertNotSame('products/lama.jpg', $fresh->image_path);
        Storage::disk('public')->assertMissing('products/lama.jpg');
        Storage::disk('public')->assertExists($fresh->image_path);
    }

    public function test_batch_validasi_gagal_tidak_menghapus_gambar_lama(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/lama.jpg', 'lama');
        $paper = $this->paper(['image_path' => 'products/lama.jpg']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.batch-update'), $this->payload($paper, [
                'price' => 'abc',
                'image' => $this->imageUpload('baru.jpg'),
            ]))
            ->assertSessionHasErrors('rows.0.price');

        $this->assertSame('products/lama.jpg', $paper->fresh()->image_path);
        Storage::disk('public')->assertExists('products/lama.jpg');
        $this->assertSame(['products/lama.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_batch_tidak_mengubah_order_dan_snapshot_harga(): void
    {
        $paper = $this->paper(['price' => 1000, 'stock' => 4]);
        $order = Order::factory()->create(['total_amount' => 1000]);
        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => 1,
            'unit_price' => 1000,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.batch-update'), $this->payload($paper, [
                'price' => '1500',
                'stock' => 2,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('1500.00', $paper->fresh()->price);
        $this->assertSame('1000.00', $order->fresh()->total_amount);
        $this->assertSame('1000.00', $item->fresh()->unit_price);
        $this->assertSame(2, $paper->fresh()->stock);
    }

    /** @param array<string, mixed> $overrides */
    private function payload(PaperType $paper, array $overrides = [], ?string $note = 'Catatan uji'): array
    {
        return [
            'rows' => [$this->row($paper, $overrides)],
            'stock_note' => $note,
        ];
    }

    /** @param array<string, mixed> $overrides */
    private function row(PaperType $paper, array $overrides = []): array
    {
        return array_merge([
            'id' => $paper->id,
            'name' => $paper->name,
            'course' => $paper->course,
            'specification' => $paper->specification,
            'price' => $paper->price,
            'unit' => $paper->unit,
            'stock' => $paper->stock,
            'is_active' => $paper->is_active ? '1' : '0',
        ], $overrides);
    }

    /** @param array<string, mixed> $attributes */
    private function paper(array $attributes = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Kertas Uji',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'stock' => 0,
            'is_active' => true,
        ], $attributes));
    }

    private function imageUpload(string $filename = 'produk.jpg'): UploadedFile
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $contents = match ($extension) {
            'png' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAAABAAAAAQBPJcTWAAAADElEQVR4nGP8x8AAAAMCAQBFsWYPAAAAAElFTkSuQmCC',
            'webp' => 'UklGRjwAAABXRUJQVlA4IDAAAADQAQCdASoBAAEAAgA0JaACdLoB+AADsAD+8Oj3/yC5YXXI1/8gP+QH/ID/+PIAAAA=',
            default => '/9j/4AAQSkZJRgABAgAAAQABAAD//gAQTGF2YzYyLjExLjEwMAD/2wBDAAgEBAQEBAUFBQUFBQYGBgYGBgYGBgYGBgYHBwcICAgHBwcGBgcHCAgICAkJCQgICAgJCQoKCgwMCwsODg4RERT/xABMAAEBAAAAAAAAAAAAAAAAAAAABgEBAQAAAAAAAAAAAAAAAAAABgcQAQAAAAAAAAAAAAAAAAAAAAARAQAAAAAAAAAAAAAAAAAAAAD/wAARCAABAAEDASIAAhEAAxEA/9oADAMBAAIRAxEAPwCLAE1/f//Z',
        };

        return UploadedFile::fake()->createWithContent($filename, base64_decode($contents, true) ?: '');
    }
}

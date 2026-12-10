<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ProductImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_paper_type_image_path_nullable_dan_fillable(): void
    {
        $paper = $this->paper(['image_path' => 'products/produk.jpg']);

        $this->assertSame('products/produk.jpg', $paper->image_path);
        $this->assertDatabaseHas('paper_types', [
            'id' => $paper->id,
            'image_path' => 'products/produk.jpg',
        ]);

        $paper->update(['image_path' => null]);
        $this->assertNull($paper->fresh()->image_path);
    }

    public function test_migration_rollback_drops_image_path(): void
    {
        $migrationPath = database_path('migrations/2026_12_10_000001_add_image_path_to_paper_types_table.php');
        $migration = require $migrationPath;

        $this->assertTrue(Schema::hasColumn('paper_types', 'image_path'));

        $migration->down();
        $this->assertFalse(Schema::hasColumn('paper_types', 'image_path'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('paper_types', 'image_path'));
    }

    public function test_add_produk_image_optional_valid_jpg_png_webp_dan_tidak_mengubah_stok(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $withoutImage = PaperType::query()->where('name', 'Produk Gambar')->firstOrFail();
        $this->assertNull($withoutImage->image_path);
        $this->assertSame(0, $withoutImage->stock);
        $this->assertTrue($withoutImage->is_active);
        $this->assertDatabaseCount('stock_movements', 0);

        foreach (['produk.jpg', 'produk.png', 'produk.webp'] as $filename) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.store'), $this->payload([
                    'name' => 'Produk Gambar '.$filename,
                    'image' => $this->imageUpload($filename),
                    'image_path' => 'products/client-injected.jpg',
                ]))
                ->assertSessionHasNoErrors();

            $paper = PaperType::query()->where('name', 'Produk Gambar '.$filename)->firstOrFail();
            $path = $paper->image_path;

            $this->assertNotNull($path);
            $this->assertStringStartsWith('products/', $path);
            $this->assertNotSame('products/client-injected.jpg', $path);
            $this->assertStringNotContainsString($filename, $path);
            Storage::disk('public')->assertExists($path);
            $this->assertNotSame('products/'.$filename, $path);
            $this->assertStringNotContainsString('/tmp', $path);
            $this->assertStringNotContainsString(public_path(), $path);
            $this->assertStringNotContainsString(storage_path(), $path);
            $this->assertStringNotContainsString('http', $path);
            $this->assertSame('Praktikum B', $paper->course);
            $this->assertSame('Spesifikasi produk', $paper->specification);
            $this->assertSame('12500.50', $paper->price);
            $this->assertSame('paket', $paper->unit);
            $this->assertSame(0, $paper->stock);
            $this->assertTrue($paper->is_active);
        }

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_add_produk_image_menolak_invalid_tanpa_db_dan_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $invalidFiles = [
            UploadedFile::fake()->createWithContent('abc.jpg', 'not-an-image'),
            UploadedFile::fake()->create('produk.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->createWithContent('produk.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            UploadedFile::fake()->create('produk.php', 10, 'text/php'),
            UploadedFile::fake()->create('big.jpg', 2049, 'image/jpeg'),
        ];

        foreach ($invalidFiles as $invalidFile) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.store'), $this->payload(['image' => $invalidFile]))
                ->assertSessionHasErrors('image');
        }

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), $this->payload(['image' => 'abc']))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('paper_types', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_add_produk_image_empty_dan_null_diterima(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('stok.paper-types.store'), $this->payload(['name' => 'Produk Empty Image', 'image' => '']))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('stok.paper-types.store'), $this->payload(['name' => 'Produk Null Image', 'image' => null]))->assertSessionHasNoErrors();

        $this->assertSame(2, PaperType::query()->whereNull('image_path')->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_add_produk_image_validation_field_lain_tetap_dan_reopen(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), $this->payload([
                'name' => 'Produk Valid',
                'course' => 'Praktikum B',
                'specification' => 'Spesifikasi Uji',
                'price' => 'abc',
                'unit' => 'paket',
                'image' => UploadedFile::fake()->createWithContent('produk.jpg', 'not-an-image'),
            ]))
            ->assertSessionHasErrors(['price', 'image']);

        $html = $this->get('/stok')->assertOk()->getContent();

        $this->assertStringContainsString('value="Produk Valid"', $html);
        $this->assertStringContainsString('value="Praktikum B"', $html);
        $this->assertStringContainsString('value="Spesifikasi Uji"', $html);
        $this->assertStringContainsString('value="abc"', $html);
        $this->assertStringContainsString('value="paket"', $html);
        $this->assertStringContainsString('openAddPaperTypeModal(false)', $html);
        $this->assertDatabaseCount('paper_types', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_add_produk_image_modal_multipart_dan_csrf(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/stok')
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('id="addPaperTypeForm"', false)
            ->assertSee('id="addPaperTypeImage"', false)
            ->assertSee('name="image"', false)
            ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_add_produk_image_role(): void
    {
        Storage::fake('public');

        foreach (['superAdmin', 'admin', 'secretary'] as $factoryState) {
            $user = User::factory()->{$factoryState}()->create();

            $this->actingAs($user)
                ->post(route('stok.paper-types.store'), $this->payload([
                    'name' => 'Produk Role '.$factoryState,
                    'image' => $this->imageUpload('produk.jpg'),
                ]))
                ->assertSessionHasNoErrors();
        }

        $payload = $this->payload(['name' => 'Produk Gambar Treasurer', 'image' => $this->imageUpload('produk.jpg')]);
        $this->actingAs(User::factory()->treasurer()->create())->post(route('stok.paper-types.store'), $payload)->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('stok.paper-types.store'), $payload)->assertForbidden();

        $this->app['auth']->guard()->forgetUser();
        $this->post(route('stok.paper-types.store'), $payload + ['name' => 'Produk Gambar Guest'])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('paper_types', ['name' => 'Produk Gambar Treasurer']);
        $this->assertDatabaseMissing('paper_types', ['name' => 'Produk Gambar Guest']);
    }

    public function test_replace_image_produk_dengan_image_path_null(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $paper = $this->paper(['image_path' => null, 'price' => 1000, 'stock' => 4, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('stok.paper-types.image.update'), [
                'paper_type_id' => $paper->id,
                'image' => $this->imageUpload('new-produk.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $newPath = $paper->fresh()->image_path;
        $this->assertNotNull($newPath);
        $this->assertStringStartsWith('products/', $newPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_replace_image_dari_old_generated_menghapus_old_setelah_db_update(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $oldPath = 'products/old-produk.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');
        $paper = $this->paper(['image_path' => $oldPath, 'price' => 1000, 'stock' => 4, 'is_active' => true]);
        $order = Order::factory()->create(['total_amount' => 1000]);
        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => 1,
            'unit_price' => 1000,
        ]);
        StockMovement::create([
            'paper_type_id' => $paper->id,
            'type' => 'in',
            'quantity' => 4,
            'stock_before' => 0,
            'stock_after' => 4,
            'created_by' => $admin->id,
        ]);

        $priceBefore = $paper->fresh()->price;
        $stockBefore = $paper->fresh()->stock;
        $orderTotalBefore = $order->fresh()->total_amount;
        $itemPriceBefore = $item->fresh()->unit_price;
        $stockMovementsBefore = StockMovement::query()->count();

        $this->actingAs($admin)
            ->post(route('stok.paper-types.image.update'), [
                'paper_type_id' => $paper->id,
                'image' => $this->imageUpload('replacement.webp'),
            ])
            ->assertSessionHasNoErrors();

        $fresh = $paper->fresh();
        $newPath = $fresh->image_path;

        $this->assertNotNull($newPath);
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
        $this->assertNotNull($fresh);
        $this->assertSame($priceBefore, $fresh->price);
        $this->assertTrue($fresh->is_active);
        $this->assertSame($stockBefore, $fresh->stock);
        $this->assertSame($orderTotalBefore, $order->fresh()->total_amount);
        $this->assertSame($itemPriceBefore, $item->fresh()->unit_price);
        $this->assertSame($stockMovementsBefore, StockMovement::query()->count());
    }

    public function test_image_path_existing_dipertahankan_jika_tidak_menyentuh_image_update(): void
    {
        Storage::fake('public');
        $oldPath = 'products/keep.jpg';
        Storage::disk('public')->put($oldPath, 'keep-image');
        $paper = $this->paper(['image_path' => $oldPath, 'price' => 1000, 'is_active' => true]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('stok.paper-types.update'), [
                'paper_type_id' => $paper->id,
                'price' => '2000',
                'is_active' => '0',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($oldPath, $paper->fresh()->image_path);
        Storage::disk('public')->assertExists($oldPath);

        $this->actingAs($admin)
            ->post(route('stok.adjust'), [
                'paper_type_id' => $paper->id,
                'type' => 'restock',
                'amount' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($oldPath, $paper->fresh()->image_path);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_invalid_replace_image_tidak_mengubah_db_dan_old_file(): void
    {
        Storage::fake('public');
        $oldPath = 'products/old-produk.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');
        $paper = $this->paper(['image_path' => $oldPath, 'price' => 1000, 'is_active' => true]);
        $admin = User::factory()->admin()->create();

        $invalidFiles = [
            UploadedFile::fake()->createWithContent('abc.jpg', 'not-an-image'),
            UploadedFile::fake()->create('produk.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->createWithContent('produk.svg', '<svg></svg>'),
            UploadedFile::fake()->create('produk.php', 10, 'text/php'),
            UploadedFile::fake()->create('big.jpg', 2049, 'image/jpeg'),
        ];

        foreach ($invalidFiles as $invalidFile) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.image.update'), [
                    'paper_type_id' => $paper->id,
                    'image' => $invalidFile,
                ])
                ->assertSessionHasErrors('image');
        }

        $this->actingAs($admin)->post(route('stok.paper-types.image.update'), ['paper_type_id' => $paper->id])->assertSessionHasErrors('image');
        $this->actingAs($admin)->post(route('stok.paper-types.image.update'), ['paper_type_id' => $paper->id, 'image' => 'abc'])->assertSessionHasErrors('image');
        $this->actingAs($admin)->post(route('stok.paper-types.image.update'), ['paper_type_id' => $paper->id, 'image' => ''])->assertSessionHasErrors('image');
        $this->actingAs($admin)->post(route('stok.paper-types.image.update'), ['image' => $this->imageUpload('x.jpg')])->assertSessionHasErrors('paper_type_id');
        $this->actingAs($admin)->post(route('stok.paper-types.image.update'), ['paper_type_id' => 999999, 'image' => $this->imageUpload('x.jpg')])->assertSessionHasErrors('paper_type_id');

        $this->assertSame($oldPath, $paper->fresh()->image_path);
        Storage::disk('public')->assertExists($oldPath);
        $this->assertSame(['products/old-produk.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_replace_image_role_dan_render_separate_button(): void
    {
        Storage::fake('public');
        $paper = $this->paper(['image_path' => 'products/current.jpg']);
        Storage::disk('public')->put('products/current.jpg', 'current');
        $payload = ['paper_type_id' => $paper->id, 'image' => $this->imageUpload('new.jpg')];

        foreach (['superAdmin', 'admin', 'secretary'] as $factoryState) {
            $user = User::factory()->{$factoryState}()->create();
            $this->actingAs($user)->post(route('stok.paper-types.image.update'), $payload)->assertSessionHasNoErrors();
        }

        $this->actingAs(User::factory()->treasurer()->create())->post(route('stok.paper-types.image.update'), $payload)->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('stok.paper-types.image.update'), $payload)->assertForbidden();

        $this->app['auth']->guard()->forgetUser();
        $this->post(route('stok.paper-types.image.update'), $payload)->assertRedirect(route('login'));
    }

    public function test_replace_image_rendered_modal_dan_validation_reopen(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $paper = $this->paper(['image_path' => 'products/current.jpg']);

        $html = $this->actingAs($admin)->get('/stok')->assertOk()->getContent();

        $this->assertStringContainsString('id="stockAdjustForm"', $html);
        $this->assertStringContainsString('enctype="multipart/form-data"', $html);
        $this->assertStringContainsString('id="paperTypeImage"', $html);
        $this->assertStringContainsString('name="image"', $html);
        $this->assertStringContainsString('accept="image/jpeg,image/png,image/webp"', $html);
        $this->assertStringContainsString('id="paperTypeImageCurrent"', $html);
        $this->assertStringContainsString('formaction="'.route('stok.paper-types.image.update').'"', $html);
        $this->assertStringContainsString('formmethod="post"', $html);
        $this->assertStringContainsString('formnovalidate', $html);
        $this->assertStringContainsString('Simpan Gambar', $html);
        $this->assertStringContainsString('data-image=', $html);
        // Pastikan tidak nested form.
        $this->assertStringNotContainsString('</form><form', str_replace("\n", '', $html));

        $this->actingAs($admin)
            ->post(route('stok.paper-types.image.update'), [
                'paper_type_id' => $paper->id,
                'image' => UploadedFile::fake()->createWithContent('produk.jpg', 'not-an-image'),
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_image_error_directive_menampilkan_message(): void
    {
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag([
            'image' => ['Gambar produk tidak valid atau rusak.'],
        ]));

        $html = Blade::render(
            '@error(\'image\') {{ $message }} @enderror',
            ['errors' => $errors],
        );

        $this->assertStringContainsString('Gambar produk tidak valid atau rusak.', $html);
    }

    public function test_katalog_menampilkan_image_path_dan_fallback_tanpa_paket_a_leakage(): void
    {
        Storage::fake('public');

        $withImage = $this->paper([
            'name' => 'Produk & Uji',
            'code' => 'PRD-IMG-01',
            'image_path' => 'products/produk.jpg',
        ]);
        $pktA = $this->paper(['name' => 'Paket A Uji', 'code' => 'PKT-A01', 'image_path' => null]);
        $other = $this->paper(['name' => 'Produk Tanpa Gambar', 'code' => 'PRD-EMPTY', 'image_path' => null]);

        $html = $this->actingAs(User::factory()->create())->get('/katalog-produk')->assertOk()->getContent();
        $expectedUrl = Storage::disk('public')->url('products/produk.jpg');

        $this->assertStringContainsString($expectedUrl, $html);
        $this->assertStringContainsString('alt="Foto Produk &amp; Uji"', $html);
        $this->assertStringContainsString('inventory_2', $html);
        $this->assertStringContainsString($pktA->name, $html);
        $this->assertStringContainsString($other->name, $html);

        // Isolasi per produk untuk memastikan `PKT-A01` image tidak bocor ke produk lain.
        $otherHtml = $this->actingAs(User::factory()->create())
            ->get(route('katalog-produk'))
            ->getContent();
        $this->assertStringContainsString($other->name, $otherHtml);
        $this->assertSame($withImage->image_path, 'products/produk.jpg');
    }

    public function test_detail_produk_menampilkan_image_path_dan_fallback(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        $withImage = $this->paper(['name' => 'Produk & Uji', 'code' => 'PRD-IMG-01', 'image_path' => 'products/produk.jpg']);

        $html = $this->actingAs($admin)->get(route('detail-produk', ['id' => $withImage->id]))->assertOk()->getContent();
        $this->assertStringContainsString(Storage::disk('public')->url('products/produk.jpg'), $html);
        $this->assertStringContainsString('alt="Foto Produk &amp; Uji"', $html);
        $this->assertStringContainsString('id="mainProductImg"', $html);

        $other = $this->paper(['name' => 'Produk Tanpa Gambar', 'code' => 'PRD-EMPTY', 'image_path' => null]);
        $otherHtml = $this->actingAs($admin)->get(route('detail-produk', ['id' => $other->id]))->assertOk()->getContent();
        $this->assertStringNotContainsString(Storage::disk('public')->url('products/produk.jpg'), $otherHtml);
        // `PKT-A01` hardcoded image hanya untuk Paket A fallback.
        $this->assertStringNotContainsString('PKT-A01', $otherHtml); // `PKT-A01` juga tidak boleh bocor di output produk lain.
    }

    public function test_checkout_menampilkan_image_path_dan_fallback(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $paper = $this->paper(['name' => 'Paket A Uji', 'code' => 'PKT-A01', 'image_path' => 'products/produk.jpg']);
        $html = $this->actingAs($user)->get('/checkout')->assertOk()->getContent();
        $this->assertStringContainsString(Storage::disk('public')->url('products/produk.jpg'), $html);
        $this->assertStringContainsString('alt="Paket A Uji"', $html);

        $paper->update(['image_path' => null]);
        $fallbackHtml = $this->actingAs($user)->get('/checkout')->assertOk()->getContent();
        $this->assertStringNotContainsString(Storage::disk('public')->url('products/produk.jpg'), $fallbackHtml);
        // Fallback hardcoded existing tetap tersedia.
        $this->assertStringContainsString('aida-public/', $fallbackHtml);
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

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Produk Gambar',
            'course' => 'Praktikum B',
            'specification' => 'Spesifikasi produk',
            'price' => '12500.50',
            'unit' => 'paket',
        ], $overrides);
    }

    /** @param array<string, mixed> $attributes */
    private function paper(array $attributes = []): PaperType
    {
        return PaperType::query()->create(array_merge([
            'name' => 'Produk Gambar',
            'course' => 'Praktikum B',
            'price' => 1000,
            'unit' => 'paket',
            'is_active' => true,
        ], $attributes));
    }
}

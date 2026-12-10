<?php

namespace Tests\Feature;

use App\Models\PaperType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

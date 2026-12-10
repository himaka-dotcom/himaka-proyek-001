<?php

namespace Tests\Feature;

use App\Models\PaperType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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

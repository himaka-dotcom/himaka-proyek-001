<?php

namespace Tests\Feature;

use App\Models\PaperType;
use Database\Seeders\PaperTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperTypeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_paket_a_yang_aktif(): void
    {
        $this->seed(PaperTypeSeeder::class);

        $this->assertSame(1, PaperType::query()->where('is_active', true)->count());

        $package = PaperType::query()->where('is_active', true)->firstOrFail();
        $this->assertSame('PKT-A01', $package->code);
        $this->assertSame('paket', $package->unit);
        $this->assertEqualsWithDelta(50000.0, (float) $package->price, 0.001);
    }

    public function test_seeder_idempoten(): void
    {
        $this->seed(PaperTypeSeeder::class);
        $this->seed(PaperTypeSeeder::class);

        $this->assertSame(1, PaperType::query()->where('code', 'PKT-A01')->count());
        $this->assertSame(1, PaperType::query()->where('is_active', true)->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPesananPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_user_tampil_di_atas_konten_halaman(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('riwayat-pesanan'));

        $response->assertOk();
        // Header layout harus muncul sebelum isi halaman, bukan setelahnya.
        $response->assertSeeInOrder(['LAB DIVISION', 'Belum Ada Pesanan']);
    }
}

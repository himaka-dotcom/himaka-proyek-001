<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_redirect_ke_login(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_mahasiswa_bisa_logout(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_sidebar_menampilkan_nama_dan_role_user(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Budi Santoso']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee('Budi Santoso')
            ->assertSee('Admin')
            ->assertSee(route('logout'), false);
    }
}

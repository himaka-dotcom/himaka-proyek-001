<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginLastActiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_menulis_last_login_at(): void
    {
        // Given: user tanpa profil (seluruh test RefreshDatabase mulai dari bersih)
        $user = User::factory()->admin()->create();

        // When: login dengan kredensial asli
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        // Then: profile tercipta/ditulis dengan last_login_at
        $user->refresh();
        $this->assertNotNull($user->profile->last_login_at,
            'last_login_at harus terisi setelah login');
    }

    public function test_login_menulis_last_login_at_tanpa_profil_awal(): void
    // user dibuat tanpa profil → POST /login → redirect (bukan 500) dan profil tercipta dengan last_login_at terisi
    {
        $user = User::factory()->admin()->create();

        // Pastikan profil dihapus sebelum login
        $user->profile()->delete();

        // When: login dengan kredensial asli
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        // Then: redirect ke dashboard (bukan error)
        $response->assertRedirect('/dashboard');

        // And: profil tercipta dengan last_login_at terisi
        $user->refresh();
        $this->assertNotNull($user->profile->last_login_at,
            'last_login_at harus terisi setelah login meskipun profil dulu tidak ada');
    }
}

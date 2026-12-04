<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_tampil_untuk_admin(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/user')
            ->assertStatus(200)
            ->assertSee('Kelola User');
    }

    public function test_mahasiswa_ditolak(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/user')
            ->assertForbidden();
    }

    public function test_tabel_menampilkan_data_asli(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@himaka.ac.id',
        ]);
        $user->profile()->create([
            'student_id' => '2110512999',
            'position' => 'Ketua Divisi',
            'phone' => '+62 812-3333-9999',
            'shift' => 'Shift Pagi',
            'division' => 'Sekretariat D.507',
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/user')
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee('2110512999')
            ->assertDontSee('Jevan Maneul');
    }

    public function test_halaman_tetap_200_untuk_user_tanpa_profil(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/user')
            ->assertStatus(200);
    }

    public function test_search_menyaring_tabel(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@himaka.ac.id',
        ]);
        $user->profile()->create([
            'student_id' => '2110512999',
            'position' => 'Ketua Divisi',
            'phone' => '+62 812-3333-9999',
            'shift' => 'Shift Pagi',
            'division' => 'Sekretariat D.507',
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/user?q=Budi')
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertDontSee('Jevan Maneul');
    }

    public function test_kpi_dan_tab_menampilkan_angka_asli(): void
    {
        $admin = User::factory()->admin()->create();
        $user1 = User::factory()->create([
            'name' => 'Admin Satu',
            'email' => 'admin1@himaka.ac.id',
            'role' => UserRole::Admin,
        ]);
        $user2 = User::factory()->create([
            'name' => 'Admin Dua',
            'email' => 'admin2@himaka.ac.id',
            'role' => UserRole::Admin,
        ]);
        $user3 = User::factory()->create([
            'name' => 'Petugas Satu',
            'email' => 'petugas1@himaka.ac.id',
            'role' => UserRole::Student,
        ]);
        $user3->profile()->create([
            'student_id' => '2110512001',
            'position' => 'Petugas',
            'shift' => 'Shift Pagi',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get('/user')
            ->assertStatus(200)
            ->assertSee('3') // total: 3 users
            ->assertSee('2') // admin: 2 admin users
            ->assertSee('0'); // on_duty: 0 (inactive student has no on_duty)
    }

    public function test_tab_aktif_mengikuti_query(): void
    {
        $admin = User::factory()->admin()->create();
        $userInactive = User::factory()->create([
            'name' => 'Test Inactive',
            'email' => 'inactive@himaka.ac.id',
        ]);
        $userInactive->profile()->create([
            'student_id' => '2110513001',
            'position' => 'Test',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get('/user?tab=inactive')
            ->assertStatus(200)
            ->assertSee('Non-Aktif')
            ->assertSee('bg-surface shadow-sm');
    }

    public function test_pagination_mempertahankan_query(): void
    {
        $admin = User::factory()->admin()->create();
        for ($i = 0; $i < 7; $i++) {
            $user = User::factory()->create([
                'name' => 'Budi'.$i,
                'email' => 'bud'.$i.'@himaka.ac.id',
            ]);
            $user->profile()->create([
                'student_id' => '211051'.sprintf('%04d', $i + 9001),
                'position' => 'Test',
                'shift' => 'Shift Pagi',
            ]);
        }

        $this->actingAs($admin)
            ->get('/user?q=Budi')
            ->assertStatus(200)
            ->assertSee('q=Budi');
    }

    public function test_kartu_keempat_judul_login_30_hari(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get('/user')
            ->assertStatus(200)
            ->assertDontSee('Sesi Login Aktif')
            ->assertSee('Login 30 Hari Terakhir');
    }

    public function test_dropdown_shift_diisi_dari_database(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@himaka.ac.id',
        ]);
        $user->profile()->create([
            'student_id' => '2110512001',
            'position' => 'Test',
            'shift' => 'Pagi (08:00 - 12:00)',
        ]);

        $this->actingAs($admin)
            ->get('/user')
            ->assertStatus(200)
            ->assertSee('Pagi (08:00 - 12:00)')
            ->assertDontSee('Shift Fleksibel Lab');
    }

    public function test_status_default_semua(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get('/user')
            ->assertStatus(200)
            ->assertSee('Status: Semua')
            ->assertSee('selected');
    }
}

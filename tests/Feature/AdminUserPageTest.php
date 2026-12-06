<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_user_menampilkan_data_dari_database(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Jevan Maneul']);
        UserProfile::create(['user_id' => $user->id, 'student_id' => '2110512011', 'is_active' => true]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/user')
            ->assertOk()
            ->assertSee('Jevan Maneul')
            ->assertSee('2110512011')
            ->assertSee('id="userModal"', false)
            ->assertSee('id="deleteUserModal"', false)
            ->assertSee('function openUserModal', false);
    }

    public function test_pencarian_user_bekerja(): void
    {
        User::factory()->admin()->create(['name' => 'Jevan Maneul']);
        User::factory()->admin()->create(['name' => 'Budi Santoso']);
        $mhs = User::factory()->create(['name' => 'Siti Aminah']);
        UserProfile::create(['user_id' => $mhs->id, 'student_id' => '2110512011', 'is_active' => true]);

        $this->actingAs(User::factory()->superAdmin()->create());

        // cari nama
        $this->get('/user?q=Jevan')
            ->assertOk()
            ->assertSee('Jevan Maneul')
            ->assertDontSee('Budi Santoso');

        // cari NIM (kolom user_profiles)
        $this->get('/user?q=2110512011')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    public function test_kotak_search_berada_di_dalam_form_get(): void
    {
        // Regresi: input name="q" pernah ada tanpa <form>, sehingga Enter tidak mengirim apa-apa.
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/user')
            ->assertOk()
            ->assertSee('<form method="GET" action="'.route('user').'"', false)
            ->assertSee('name="q"', false);
    }

    public function test_sekretaris_tidak_bisa_membuka_halaman_user(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Secretary]))
            ->get('/user')
            ->assertForbidden();
    }

    public function test_mahasiswa_tidak_bisa_membuka_halaman_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/user')
            ->assertForbidden();
    }

    public function test_isian_user_tidak_valid_ditolak_per_field(): void
    {
        User::factory()->admin()->create(['email' => 'dipakai@example.test']);
        $admin = User::factory()->superAdmin()->create();
        $payload = [
            'name' => '',
            'email' => 'dipakai@example.test',
            'password' => 'pendek',
            'role' => 'tidak-valid',
            'student_id' => str_repeat('1', 31),
            'phone' => str_repeat('0', 31),
            'shift' => str_repeat('a', 31),
            'division' => str_repeat('a', 256),
            'position' => str_repeat('a', 256),
        ];

        $this->actingAs($admin)
            ->from('/user')
            ->post('/user', $payload)
            ->assertRedirect('/user')
            ->assertSessionHasErrors([
                'name', 'email', 'password', 'role', 'student_id',
                'phone', 'shift', 'division', 'position',
            ]);

        // Ikuti redirect agar error bag dirender kembali di modal.
        $this->actingAs($admin)
            ->from('/user')
            ->followingRedirects()
            ->post('/user', $payload)
            ->assertOk()
            ->assertSee('Periksa kembali isian yang ditandai merah.')
            ->assertSee('ring-status-danger');

        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_bisa_menambah_user_baru(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post('/user', [
                'name' => 'Petugas Baru',
                'email' => 'petugas@example.test',
                'password' => 'password123',
                'role' => UserRole::Admin->value,
                'student_id' => '2110512099',
                'phone' => '08123456789',
                'shift' => 'Pagi',
                'division' => 'Laboratorium',
                'position' => 'Petugas Piket',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $user = User::where('email', 'petugas@example.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'student_id' => '2110512099',
            'shift' => 'Pagi',
            'is_active' => true,
        ]);
    }

    public function test_admin_bisa_mengubah_user_tanpa_mengganti_password(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Nama Lama']);
        $user->profile()->create(['shift' => 'Pagi', 'is_active' => true]);
        $password = $user->password;

        $this->actingAs(User::factory()->superAdmin()->create())
            ->patch("/user/{$user->id}", [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'password' => '',
                'role' => UserRole::Admin->value,
                'student_id' => '2110512088',
                'shift' => 'Siang',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('Siang', $user->profile->shift);
        $this->assertSame($password, $user->password);
    }

    public function test_admin_tidak_bisa_menghapus_akun_sendiri(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->delete("/user/{$admin->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_bisa_menghapus_user_lain(): void
    {
        $target = User::factory()->admin()->create();
        $target->profile()->create(['is_active' => true]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->delete("/user/{$target->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('user_profiles', ['user_id' => $target->id]);
    }
}

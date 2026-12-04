<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\UserAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private UserAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = app(UserAdmin::class);
    }

    public function test_search_mencari_nama_dan_nim(): void
    {
        $user = User::factory()->create(['name' => 'Budi Pratama', 'email' => 'budi@example.com']);
        UserProfile::create([
            'user_id' => $user->id,
            'student_id' => '2110512345',
            'phone' => '081234567890',
            'is_active' => true,
            'position' => 'Ketua HMII',
        ]);

        $result = $this->admin->search(['q' => 'Budi']);

        $this->assertSame(1, $result->total());
        $this->assertSame('Budi Pratama', $result->first()->name);
    }

    public function test_q_dengan_karakter_wildcard_bukan_regex(): void
    {
        $user = User::factory()->create(['name' => 'Diskon 100%', 'email' => 'diskon@example.com']);
        UserProfile::create([
            'user_id' => $user->id,
            'student_id' => '2110512345',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $user2 = User::factory()->create(['name' => 'Diskon 1000', 'email' => 'diskon2@example.com']);
        UserProfile::create([
            'user_id' => $user2->id,
            'student_id' => '2110512346',
            'phone' => '081234567891',
            'is_active' => true,
        ]);

        // q='100%' hanya match user pertama, bukan kedua
        $result = $this->admin->search(['q' => '100%']);

        $this->assertSame(1, $result->total());
        $this->assertSame('Diskon 100%', $result->first()->name);
    }

    public function test_filter_tab_admin_dan_petugas(): void
    {
        // User admin (role != Student)
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        // User tanpa profile
        User::factory()->create(['role' => UserRole::Student]);
        // User student dengan profile shift terisi
        $student = User::factory()->create(['role' => UserRole::Student]);
        UserProfile::create([
            'user_id' => $student->id,
            'student_id' => '2110512345',
            'phone' => '081234567890',
            'is_active' => true,
            'shift' => 'SIang',
        ]);

        // tab=admin: hanya admin (role != Student)
        $result = $this->admin->search(['tab' => 'admin']);
        $this->assertSame(1, $result->total());

        // tab=petugas: student dengan profile.shift terisi
        $result = $this->admin->search(['tab' => 'petugas']);
        $this->assertSame(1, $result->total());
        $this->assertSame($student->id, $result->first()->id);
    }

    public function test_filter_status_inactive_hanya_yang_is_active_false(): void
    {
        $user = User::factory()->create(['role' => UserRole::Student]);
        UserProfile::create([
            'user_id' => $user->id,
            'student_id' => '2110512345',
            'phone' => '081234567890',
            'is_active' => false,
        ]);

        $result = $this->admin->search(['status' => 'inactive']);

        $this->assertSame(1, $result->total());
        $this->assertFalse($result->first()->profile->is_active);
    }

    public function test_per_page_dibatasi_dan_default_6(): void
    {
        // Buat 7 user dengan profile
        for ($i = 0; $i < 7; $i++) {
            $user = User::factory()->create();
            UserProfile::create([
                'user_id' => $user->id,
                'student_id' => '211051234'.$i,
                'phone' => '0812345678'.$i,
                'is_active' => true,
            ]);
        }

        // search([]) tanpa per_page -> default 6, hanya 6 item
        $result = $this->admin->search([]);
        $this->assertSame(6, $result->perPage());
        $this->assertSame(7, $result->total());

        // search([], 0) tidak error dan di-clamp ke default
        $result = $this->admin->search([], 0);
        $this->assertSame(6, $result->perPage());
    }

    public function test_search_tanpa_filter_menampilkan_user_tanpa_profile(): void
    {
        // User tanpa profile row
        User::factory()->create(['role' => UserRole::Student]);

        // Ruling 3: profile-less user must still appear when q=''
        $result = $this->admin->search(['q' => '']);

        $this->assertSame(1, $result->total());
    }

    public function test_counts_mencerminkan_data_asli(): void
    {
        // 2 admin (tanpa profil dan dengan profil)
        $admin1 = User::factory()->create(['role' => UserRole::Admin]);
        $admin2 = User::factory()->create(['role' => UserRole::Admin]);
        UserProfile::create([
            'user_id' => $admin2->id,
            'is_active' => true,
            'shift' => null,
            'last_login_at' => now()->subDays(60),
        ]);
        // 1 student + profil.shift='Pagi'
        $studentWithShift = User::factory()->create(['role' => UserRole::Student]);
        UserProfile::create([
            'user_id' => $studentWithShift->id,
            'student_id' => '2110512345',
            'is_active' => true,
            'shift' => 'Pagi',
        ]);
        // 1 student tanpa profil
        User::factory()->create(['role' => UserRole::Student]);
        // 1 profil.is_active=false
        $inactiveStudent = User::factory()->create(['role' => UserRole::Student]);
        UserProfile::create([
            'user_id' => $inactiveStudent->id,
            'student_id' => '2110512346',
            'is_active' => false,
            'shift' => null,
        ]);

        $result = $this->admin->counts();

        $this->assertSame(5, $result['total']);
        $this->assertSame(2, $result['admin']);
        $this->assertSame(1, $result['petugas']);
        $this->assertSame(1, $result['inactive']);
        $this->assertSame(1, $result['on_duty']);
        $this->assertSame(0, $result['login_30d']);
    }

    public function test_login_30d_hitung_last_login_at_kurang_30_hari(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        UserProfile::create([
            'user_id' => $user->id,
            'is_active' => true,
            'shift' => 'SIang',
            'last_login_at' => now()->subDays(5),
        ]);

        $result = $this->admin->counts();

        $this->assertSame(1, $result['login_30d']);
    }

    public function test_shift_options_mengembalikan_nilai_unik_terurut(): void
    {
        $user1 = User::factory()->create(['role' => UserRole::Admin]);
        UserProfile::create(['user_id' => $user1->id, 'shift' => 'Pagi']);

        $user2 = User::factory()->create(['role' => UserRole::Student]);
        UserProfile::create(['user_id' => $user2->id, 'shift' => 'Malam']);

        $user3 = User::factory()->create(['role' => UserRole::Student]);
        UserProfile::create(['user_id' => $user3->id, 'shift' => 'Pagi']); // duplicate

        $result = $this->admin->shiftOptions();

        $this->assertEquals(['Malam', 'Pagi'], $result);
    }
}

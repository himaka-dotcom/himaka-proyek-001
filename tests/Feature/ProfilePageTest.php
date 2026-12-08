<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_data_profil_dan_statistik_diambil_dari_database(): void
    {
        $user = User::factory()->create([
            'name' => 'Ghani Pratama',
            'email' => 'ghani@univ.ac.id',
        ]);
        $user->profile()->create([
            'student_id' => '21081020',
            'phone' => '081289123456',
            'faculty' => 'Fakultas Teknik',
            'major' => 'Teknik Informatika',
            'class_name' => 'TI-A • Kelompok 4',
            'is_active' => true,
            'last_login_at' => now(),
        ]);

        Order::factory()->for($user)->create(['status' => OrderStatus::Ordered]);
        Order::factory()->for($user)->pickedUp()->create();
        Order::factory()->for($user)->cancelled()->create();

        $response = $this->actingAs($user)->get(route('profile'));

        $response->assertOk();
        $response->assertSee('Ghani Pratama');
        $response->assertSee('21081020');
        $response->assertSee('ghani@univ.ac.id');
        $response->assertSee('081289123456');
        $response->assertSee('TI-A • Kelompok 4');
        $response->assertSee('Fakultas Teknik');
        $response->assertSee('2 Pesanan');
        $response->assertSee('1 Selesai');
        // Pesanan dibatalkan tidak ikut dihitung.
        $this->assertSame(2, $response->viewData('totalOrders'));
        $this->assertSame(1, $response->viewData('pickedUpOrders'));
    }

    public function test_mahasiswa_dapat_memperbarui_kontak_kelas_dan_fakultas(): void
    {
        $user = User::factory()->create();
        $user->profile()->create([]);

        $response = $this
            ->from(route('profile'))
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'phone' => '081200000000',
                'class_name' => 'TI-B',
                'faculty' => 'Fakultas Teknik',
            ]);

        $response->assertRedirect(route('profile'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'phone' => '081200000000',
            'class_name' => 'TI-B',
            'faculty' => 'Fakultas Teknik',
        ]);
    }

    public function test_field_terkunci_tidak_dapat_diubah_dari_form_profil(): void
    {
        $user = User::factory()->create(['name' => 'Nama Asli']);
        $user->profile()->create(['student_id' => '21081020']);

        $this->from(route('profile'))
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Palsu',
                'student_id' => '99999999',
                'is_active' => false,
            ]);

        $user->refresh();
        $this->assertSame('Nama Asli', $user->name);
        $this->assertSame('21081020', $user->profile->student_id);
        $this->assertTrue($user->profile->is_active);
    }

    public function test_nomor_telepon_terlalu_panjang_ditolak(): void
    {
        $user = User::factory()->create();
        $user->profile()->create([]);

        $this->from(route('profile'))
            ->actingAs($user)
            ->patch(route('profile.update'), ['phone' => str_repeat('1', 31)])
            ->assertSessionHasErrors('phone');
    }

    public function test_user_tanpa_baris_profil_tetap_dapat_membuka_halaman(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('profile'))->assertOk();
    }

    public function test_nama_user_di_escape_di_halaman_profil(): void
    {
        $user = User::factory()->create(['name' => '<b>Ghani</b>']);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertSee('&lt;b&gt;Ghani&lt;/b&gt;', false)
            ->assertDontSee('<b>Ghani</b>', false);
    }

    public function test_guest_tidak_dapat_mengubah_profil(): void
    {
        $this->patch(route('profile.update'), ['phone' => '081200000000'])
            ->assertRedirect(route('login'));
    }

    public function test_simpan_profil_membuat_baris_profil_bila_belum_ada(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), ['phone' => '081200000001'])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'phone' => '081200000001',
        ]);
    }

    public function test_email_tidak_dapat_diubah_dari_form_profil(): void
    {
        $user = User::factory()->create(['email' => 'asli@univ.ac.id']);
        $user->profile()->create([]);

        $this->actingAs($user)
            ->patch(route('profile.update'), ['email' => 'palsu@univ.ac.id']);

        $this->assertSame('asli@univ.ac.id', $user->refresh()->email);
    }

    public function test_form_menampilkan_identitas_user_yang_login(): void
    {
        $user = User::factory()->create(['name' => 'Nama Uji']);
        $user->profile()->create(['student_id' => '99999999']);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertSee('Nama Uji')
            ->assertSee('99999999')
            ->assertDontSee('Ghani Pratama')
            ->assertDontSee('21081020');
    }
}

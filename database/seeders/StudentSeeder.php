<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    /**
     * Akun demo mahasiswa (bukan admin) untuk mencoba alur user:
     * checkout, tiket COD, dan halaman Riwayat Pesanan.
     *
     * NIM sengaja disamakan dengan pesanan contoh milik "Siti Aminah"
     * di OrderSeeder, supaya riwayat langsung terisi lewat fallback NIM.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'mahasiswa@himaka.com'],
            [
                'name' => 'Siti Aminah',
                'password' => Hash::make('Mahasiswa123!'),
                'role' => UserRole::Student,
            ]
        );

        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'student_id' => '2310513010',
                'phone' => '081234567890',
                'faculty' => 'Teknik',
                'major' => 'Teknik Informatika (S1)',
                'class_name' => 'IF-4A',
                'position' => UserRole::Student->label(),
                'is_active' => true,
            ]
        );
    }
}

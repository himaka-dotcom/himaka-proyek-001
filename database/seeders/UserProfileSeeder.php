<?php

namespace Database\Seeders; 
use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;

class UserProfileSeeder extends Seeder
{
    public function run(): void
    {
        $profiles = [
            'superadmin@himaka.com' => [
                'phone' => '081244910021',
                'shift' => 'Fleksibel',
                'division' => 'Divisi Lab & Logistik',
                'position' => 'Super Admin',
            ],
            'admin@himaka.com' => [
                'phone' => '081244910022',
                'shift' => 'Pagi (08:00 - 12:00)',
                'division' => 'Sekretariat D.507',
                'position' => 'Admin Lab',
            ],
            'sekretaris@himaka.com' => [
                'phone' => '085719238890',
                'shift' => 'Pagi (08:00 - 12:00)',
                'division' => 'Sekretariat D.507',
                'position' => 'Sekretaris',
            ],
            'bendahara@himaka.com' => [
                'phone' => '085719238891',
                'shift' => 'Siang (12:00 - 16:00)',
                'division' => 'Meja Kasir & COD',
                'position' => 'Bendahara',
            ],
        ];

        User::query()->each(function (User $user) use ($profiles) {
            $data = $profiles[$user->email] ?? [];
            $isStaff = $user->role instanceof UserRole && $user->role->canAccessAdmin();

            UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'student_id' => $isStaff ? null : '21105'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                    'phone' => $data['phone'] ?? null,
                    'faculty' => 'Teknik',
                    'major' => $isStaff ? null : 'Teknik Informatika (S1)',
                    'shift' => $data['shift'] ?? null,
                    'division' => $data['division'] ?? null,
                    'position' => $data['position'] ?? $user->role?->label(),
                    'is_active' => true,
                ]
            );
        });
    }
}

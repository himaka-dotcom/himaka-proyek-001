<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super Admin HIMAKA',
                'email' => 'superadmin@himaka.com',
                'password' => 'SuperAdmin123!',
                'role' => 'super_admin',
            ],
            [
                'name' => 'Admin HIMAKA',
                'email' => 'admin@himaka.com',
                'password' => 'Admin123!',
                'role' => 'admin',
            ],
            [
                'name' => 'Sekretaris HIMAKA',
                'email' => 'sekretaris@himaka.com',
                'password' => 'Sekretaris123!',
                'role' => 'secretary',
            ],
            [
                'name' => 'Bendahara HIMAKA',
                'email' => 'bendahara@himaka.com',
                'password' => 'Bendahara123!',
                'role' => 'treasurer',
            ],
            [
                'name' => 'Jevan Manuel',
                'email' => 'jevan@himaka.com',
                'password' => 'jevan123!',
                'role' => 'student',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make($user['password']),
                    'role' => $user['role'],
                ]
            );
        }
    }
}

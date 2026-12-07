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
            [
                'name' => 'Nadia Putri',
                'email' => 'nadia@himaka.com',
                'password' => 'nadia123!',
                'role' => 'student',
            ],
            [
                'name' => 'Rizky Pratama',
                'email' => 'rizky@himaka.com',
                'password' => 'rizky123!',
                'role' => 'student',
            ],
            [
                'name' => 'Aulia Rahma',
                'email' => 'aulia@himaka.com',
                'password' => 'aulia123!',
                'role' => 'student',
            ],
            [
                'name' => 'Dimas Saputra',
                'email' => 'dimas@himaka.com',
                'password' => 'dimas123!',
                'role' => 'student',
            ],
            [
                'name' => 'Salsabila Azzahra',
                'email' => 'salsabila@himaka.com',
                'password' => 'salsabila123!',
                'role' => 'student',
            ],
            [
                'name' => 'Fajar Nugroho',
                'email' => 'fajar@himaka.com',
                'password' => 'fajar123!',
                'role' => 'student',
            ],
            [
                'name' => 'Intan Permata',
                'email' => 'intan@himaka.com',
                'password' => 'intan123!',
                'role' => 'student',
            ],
            [
                'name' => 'Kevin Wijaya',
                'email' => 'kevin@himaka.com',
                'password' => 'kevin123!',
                'role' => 'student',
            ],
            [
                'name' => 'Tari Melati',
                'email' => 'tari@himaka.com',
                'password' => 'tari123!',
                'role' => 'student',
            ],
            [
                'name' => 'Bagas Kara',
                'email' => 'bagas@himaka.com',
                'password' => 'bagas123!',
                'role' => 'student',
            ],
            [
                'name' => 'Citra Kirana',
                'email' => 'citra@himaka.com',
                'password' => 'citra123!',
                'role' => 'student',
            ],
            [
                'name' => 'Alvin Sanjaya',
                'email' => 'alvin@himaka.com',
                'password' => 'alvin123!',
                'role' => 'student',
            ],
            [
                'name' => 'Dinda Maharani',
                'email' => 'dinda@himaka.com',
                'password' => 'dinda123!',
                'role' => 'student',
            ],
            [
                'name' => 'Galih Prakoso',
                'email' => 'galih@himaka.com',
                'password' => 'galih123!',
                'role' => 'student',
            ],
            [
                'name' => 'Nisa Fitriani',
                'email' => 'nisa@himaka.com',
                'password' => 'nisa123!',
                'role' => 'student',
            ],
            [
                'name' => 'Reza Mahendra',
                'email' => 'reza@himaka.com',
                'password' => 'reza123!',
                'role' => 'student',
            ],
            [
                'name' => 'Vina Oktaviani',
                'email' => 'vina@himaka.com',
                'password' => 'vina123!',
                'role' => 'student',
            ],
            [
                'name' => 'Yoga Permana',
                'email' => 'yoga@himaka.com',
                'password' => 'yoga123!',
                'role' => 'student',
            ],
            [
                'name' => 'Zahra Amalia',
                'email' => 'zahra@himaka.com',
                'password' => 'zahra123!',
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

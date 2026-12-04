<?php

namespace Database\Seeders;

use App\Models\PickupSession;
use Illuminate\Database\Seeder;

class PickupSessionSeeder extends Seeder
{
    public function run(): void
    {
        $sessions = [
            ['slug' => 'pagi', 'name' => 'Sesi Pagi', 'start_time' => '09:00:00', 'end_time' => '11:30:00', 'capacity' => 40, 'sort_order' => 1],
            ['slug' => 'siang', 'name' => 'Sesi Siang', 'start_time' => '13:00:00', 'end_time' => '15:00:00', 'capacity' => 40, 'sort_order' => 2],
        ];

        foreach ($sessions as $session) {
            PickupSession::updateOrCreate(
                ['slug' => $session['slug']],
                $session + ['is_active' => true]
            );
        }
    }
}

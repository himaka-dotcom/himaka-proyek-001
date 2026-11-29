<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PaperTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Kertas Praktikum A', 'course' => 'Praktikum Contoh 1', 'price' => 5000],
            ['name' => 'Kertas Praktikum B', 'course' => 'Praktikum Contoh 2', 'price' => 7500],
        ];

        foreach ($items as $item) {
            DB::table('paper_types')->updateOrInsert(
                ['name' => $item['name'], 'course' => $item['course']],
                [
                    'price' => $item['price'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}

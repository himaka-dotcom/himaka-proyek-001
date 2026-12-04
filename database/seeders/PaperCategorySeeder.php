<?php

namespace Database\Seeders;

use App\Models\PaperCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PaperCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Kertas Praktikum', 'description' => 'Kertas laporan dan modul praktikum laboratorium.', 'sort_order' => 1],
            ['name' => 'Kertas Gambar', 'description' => 'Kertas kalkir dan media gambar teknik.', 'sort_order' => 2],
            ['name' => 'Perlengkapan Lab', 'description' => 'Map, kartu kendali, dan perlengkapan wajib lab.', 'sort_order' => 3],
            ['name' => 'Jasa Finishing', 'description' => 'Jilid, laminasi, dan penyelesaian akhir berkas.', 'sort_order' => 4],
            ['name' => 'Paket Bundel', 'description' => 'Bundel beberapa item untuk satu mata praktikum.', 'sort_order' => 5],
        ];

        foreach ($categories as $category) {
            PaperCategory::updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                    'sort_order' => $category['sort_order'],
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\PaperCategory;
use App\Models\PaperType;
use Illuminate\Database\Seeder;

class PaperTypeSeeder extends Seeder
{
    public function run(): void
    {
        $categories = PaperCategory::query()->pluck('id', 'slug');

        $items = [
            [
                'code' => 'PKT-A01',
                'category' => 'kertas-praktikum',
                'name' => 'Paket A — Bundel Lengkap Laporan',
                'course' => 'Semua Praktikum',
                'specification' => '50 lbr Graf, 1 Rim Kop A4, 10 lbr Buffalo',
                'price' => 50000,
                'unit' => 'paket',
                'sheets_per_unit' => null,
                'stock' => 100,
                'min_stock' => 10,
                'is_active' => true,
            ],
            [
                'code' => 'KGT-GRAF-A4',
                'category' => 'kertas-praktikum',
                'name' => 'Kertas Graf A4 Presisi',
                'course' => 'Praktikum Fisika Dasar (Fisdas)',
                'specification' => 'HVS 80gsm Grid Milimeter Hijau (50 lbr/bdl)',
                'price' => 500,
                'unit' => 'lembar',
                'sheets_per_unit' => 50,
                'stock' => 200,
                'min_stock' => 300,
                'is_active' => true,
            ],
            [
                'code' => 'KGT-KOP-A4',
                'category' => 'kertas-praktikum',
                'name' => 'Kertas Kop Himpunan A4',
                'course' => 'Semua Praktikum / Modul',
                'specification' => 'HVS 80gsm Logo HIMAKA Presisi Full Color',
                'price' => 300,
                'unit' => 'lembar',
                'sheets_per_unit' => 1,
                'stock' => 800,
                'min_stock' => 200,
                'is_active' => true,
            ],
            [
                'code' => 'KRT-KENDALI',
                'category' => 'perlengkapan-lab',
                'name' => 'Kartu Kendali & Lembar Asistensi',
                'course' => 'Praktikum Kimia Dasar',
                'specification' => 'Karton Buffalo Kuning 160gsm Lipat Dua',
                'price' => 1000,
                'unit' => 'lembar',
                'sheets_per_unit' => 1,
                'stock' => 100,
                'min_stock' => 120,
                'is_active' => true,
            ],
            [
                'code' => 'MAP-KANCING-BIRU',
                'category' => 'perlengkapan-lab',
                'name' => 'Map Kancing Plastik Lab (Biru)',
                'course' => 'Perlengkapan Wajib Lab',
                'specification' => 'Folio F4 Waterproof Emboss Logo Lab',
                'price' => 5000,
                'unit' => 'pcs',
                'sheets_per_unit' => null,
                'stock' => 80,
                'min_stock' => 50,
                'is_active' => true,
            ],
            [
                'code' => 'KGT-KALKIR-A3',
                'category' => 'kertas-gambar',
                'name' => 'Kertas Kalkir Presisi A3',
                'course' => 'Gambar Teknik Mesin',
                'specification' => 'Transparan 90gsm Drawing Roll Sheet',
                'price' => 2500,
                'unit' => 'lembar',
                'sheets_per_unit' => 1,
                'stock' => 150,
                'min_stock' => 50,
                'is_active' => false,
            ],
            [
                'code' => 'JLD-SPIRAL',
                'category' => 'jasa-finishing',
                'name' => 'Jilid Spiral Kawat & Mika Bening',
                'course' => 'Bundel Akhir Jarkom',
                'specification' => 'Ring Kawat 1/2 inch + Mika 0.15 Cover Depan Belakang',
                'price' => 10000,
                'unit' => 'set',
                'sheets_per_unit' => null,
                'stock' => 45,
                'min_stock' => 20,
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            PaperType::updateOrCreate(
                ['code' => $item['code']],
                [
                    'paper_category_id' => $categories[$item['category']] ?? null,
                    'name' => $item['name'],
                    'course' => $item['course'],
                    'specification' => $item['specification'],
                    'price' => $item['price'],
                    'unit' => $item['unit'],
                    'sheets_per_unit' => $item['sheets_per_unit'],
                    'stock' => $item['stock'],
                    'min_stock' => $item['min_stock'],
                    'is_active' => $item['is_active'],
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\PaperCategory;
use App\Models\PaperType;
use Illuminate\Database\Seeder;

class PaperTypeSeeder extends Seeder
{
    public function run(): void
    {
        // Kesepakatan: hanya satu paket yang dijual.
        PaperType::updateOrCreate(
            ['code' => 'PKT-A01'],
            [
                'paper_category_id' => PaperCategory::query()
                    ->where('slug', 'paket-bundel')
                    ->value('id'),
                'name' => 'Paket A - Bundel Lengkap Kertas Laporan Praktikum',
                'course' => 'Bundel Praktikum',
                'specification' => 'Kertas Graf/Logaritmik Presisi A4, Kertas Kop Resmi HIMAKA, '
                    .'Kartu Kendali & Lembar Asistensi Lab, Bonus Map Berkas Lab',
                'price' => 50000,
                'unit' => 'paket',
                'sheets_per_unit' => null,
                'stock' => 100,
                'min_stock' => 20,
                'is_active' => true,
            ]
        );

        // Jangan hapus baris lama: order_items memakai restrictOnDelete.
        // Nonaktifkan saja agar tidak muncul sebagai produk yang dijual.
        PaperType::query()
            ->where('code', '!=', 'PKT-A01')
            ->update(['is_active' => false]);
    }
}

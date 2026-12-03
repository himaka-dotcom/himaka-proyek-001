<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // Snapshot katalog saat pesanan dibuat agar riwayat tidak berubah
            // ketika master jenis kertas diedit.
            $table->string('paper_name')->nullable()->after('paper_type_id');
            $table->string('course')->nullable()->after('paper_name');
            $table->string('paper_specification')->nullable()->after('course');
            $table->string('unit', 20)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'paper_name',
                'course',
                'paper_specification',
                'unit',
            ]);
        });
    }
};

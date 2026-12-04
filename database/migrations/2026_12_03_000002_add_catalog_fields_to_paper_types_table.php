<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paper_types', function (Blueprint $table) {
            $table->foreignId('paper_category_id')
                ->nullable()
                ->after('id')
                ->constrained('paper_categories')
                ->nullOnDelete();

            $table->string('code', 30)->nullable()->unique()->after('name');
            $table->string('specification')->nullable()->after('course');

            // Satuan jual (lembar, pcs, set, bdl) dan isi per satuan.
            $table->string('unit', 20)->default('lembar')->after('price');
            $table->unsignedInteger('sheets_per_unit')->nullable()->after('unit');

            // Stok fisik dan batas minimum untuk peringatan restok.
            $table->unsignedInteger('stock')->default(0)->after('sheets_per_unit');
            $table->unsignedInteger('min_stock')->default(0)->after('stock');

            $table->text('description')->nullable()->after('min_stock');
        });
    }

    public function down(): void
    {
        Schema::table('paper_types', function (Blueprint $table) {
            $table->dropForeign(['paper_category_id']);
            $table->dropUnique(['code']);

            $table->dropColumn([
                'paper_category_id',
                'code',
                'specification',
                'unit',
                'sheets_per_unit',
                'stock',
                'min_stock',
                'description',
            ]);
        });
    }
};

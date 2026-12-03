<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('paper_type_id')
                ->constrained('paper_types')
                ->cascadeOnDelete();

            // in | out | adjustment
            $table->string('type', 20);

            // Bertanda: positif menambah stok, negatif mengurangi.
            $table->integer('quantity');
            $table->integer('stock_before');
            $table->integer('stock_after');

            // Referensi opsional, misalnya kode pesanan atau nomor nota restok.
            $table->string('reference', 100)->nullable();
            $table->text('note')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['paper_type_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};

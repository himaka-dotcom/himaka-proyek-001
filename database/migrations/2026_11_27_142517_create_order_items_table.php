<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            // Relasi ke tabel orders
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            // Relasi ke tabel paper_types
            $table->foreignId('paper_type_id')
                ->constrained('paper_types')
                ->restrictOnDelete();

            // Jumlah kertas yang dipesan
            $table->unsignedInteger('quantity');

            // Harga saat pesanan dibuat
            $table->decimal('unit_price', 10, 2);

            $table->timestamps();

            // Mencegah jenis kertas yang sama
            // dicatat dua kali dalam satu pesanan
            $table->unique(['order_id', 'paper_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};

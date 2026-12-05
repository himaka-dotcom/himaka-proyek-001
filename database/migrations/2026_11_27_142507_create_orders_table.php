<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Informasi pesanan
            $table->string('code')->unique();

            // Informasi mahasiswa
            $table->string('name');
            $table->string('student_id', 30);
            $table->string('contact', 30)->nullable();

            // Informasi pengambilan
            $table->date('pickup_date');

            // Status pesanan
            $table->enum('status', [
                'ordered',
                'printed',
                'ready',
                'picked_up',
                'cancelled',
            ])->default('ordered');

            // Status pembayaran
            $table->enum('payment_status', [
                'unpaid',
                'paid',
            ])->default('unpaid');

            // Catatan tambahan
            $table->text('notes')->nullable();

            $table->timestamps();

            // Index untuk pencarian dan filter admin
            $table->index('student_id');
            $table->index('pickup_date');
            $table->index('status');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

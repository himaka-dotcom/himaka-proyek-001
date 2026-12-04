<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name');                 // contoh: Sesi Pagi
            $table->string('slug', 30)->unique();   // contoh: pagi
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_sessions');
    }
};

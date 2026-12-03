<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            // NIM dipakai juga untuk lookup pesanan mahasiswa.
            $table->string('student_id', 30)->nullable()->unique();
            $table->string('phone', 30)->nullable();
            $table->string('faculty')->nullable();
            $table->string('major')->nullable();
            $table->string('class_name', 50)->nullable();

            // Profil petugas piket / admin.
            $table->string('shift', 30)->nullable();
            $table->string('division')->nullable();
            $table->string('position')->nullable();

            $table->string('avatar_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'last_login_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};

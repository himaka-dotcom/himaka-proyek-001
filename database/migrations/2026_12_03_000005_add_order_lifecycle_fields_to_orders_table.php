<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Pemilik pesanan (null = checkout guest).
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();

            // Sesi pengambilan: relasi ke master + snapshot slug untuk riwayat.
            $table->foreignId('pickup_session_id')
                ->nullable()
                ->after('pickup_date')
                ->constrained('pickup_sessions')
                ->nullOnDelete();
            $table->string('pickup_session', 20)->nullable()->after('pickup_date');

            // Nomor rak dan antrean loket.
            $table->string('rack_number', 20)->nullable()->after('pickup_session_id');
            $table->unsignedInteger('queue_number')->nullable()->after('rack_number');

            // Detail pembayaran di level order (ledger ada di order_payments).
            $table->string('payment_method', 20)->nullable()->after('payment_status');
            $table->timestamp('paid_at')->nullable()->after('payment_method');

            // Timestamp tiap tahap proses.
            $table->timestamp('printed_at')->nullable()->after('paid_at');
            $table->timestamp('ready_at')->nullable()->after('printed_at');
            $table->timestamp('picked_up_at')->nullable()->after('ready_at');
            $table->timestamp('cancelled_at')->nullable()->after('picked_up_at');
            $table->text('cancelled_reason')->nullable()->after('cancelled_at');

            // Total tersimpan agar laporan tidak berubah saat item diedit.
            $table->decimal('total_amount', 12, 2)->default(0)->after('notes');

            // Proteksi double-submit checkout.
            $table->string('idempotency_key', 64)->nullable()->unique()->after('total_amount');

            // Jejak petugas yang membuat / terakhir mengubah.
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Composite index untuk filter admin yang umum.
            $table->index(['status', 'pickup_date']);
            $table->index(['payment_status', 'status']);
            $table->index(['pickup_date', 'pickup_session_id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['pickup_session_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);

            $table->dropUnique(['idempotency_key']);

            $table->dropIndex(['status', 'pickup_date']);
            $table->dropIndex(['payment_status', 'status']);
            $table->dropIndex(['pickup_date', 'pickup_session_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'user_id',
                'pickup_session_id',
                'pickup_session',
                'rack_number',
                'queue_number',
                'payment_method',
                'paid_at',
                'printed_at',
                'ready_at',
                'picked_up_at',
                'cancelled_at',
                'cancelled_reason',
                'total_amount',
                'idempotency_key',
                'created_by',
                'updated_by',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel transaksi. Satu baris = satu transaksi/order.
     * is_repeat_order = true jika email tsb sudah pernah transaksi sebelumnya
     * (harus di-set saat proses import/sync data, lihat catatan di TransactionSeeder).
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')->constrained()->cascadeOnDelete();
            $table->string('trx_id')->unique();
            $table->string('email');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method'); // ATM Bersama, QRIS, GoPay, dst
            $table->boolean('is_repeat_order')->default(false);
            $table->timestamp('transaction_date');
            $table->timestamps();

            $table->index(['app_id', 'transaction_date']);
            $table->index('email');
            $table->index('payment_method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
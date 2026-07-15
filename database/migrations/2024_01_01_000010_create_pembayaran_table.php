<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemesanan_id')->unique()->constrained('pemesanan')->restrictOnDelete()->cascadeOnUpdate();
            $table->enum('metode_bayar', ['transfer_bank', 'kartu_kredit', 'kartu_debit', 'e_wallet', 'qris', 'tunai']);
            $table->string('provider', 50)->nullable();
            $table->string('nomor_referensi', 100)->unique()->nullable();
            $table->string('nomor_va', 30)->nullable();
            $table->decimal('jumlah_bayar', 12, 2);
            $table->decimal('biaya_admin', 8, 2)->default(0.00);
            $table->decimal('total_dibayar', 12, 2);
            $table->enum('status_bayar', ['pending', 'menunggu_konfirmasi', 'success', 'failed', 'expired', 'refunded'])->default('pending');
            $table->dateTime('waktu_bayar')->nullable();
            $table->dateTime('waktu_expired')->nullable();
            $table->string('snap_token', 255)->nullable();
            $table->string('payment_gateway', 50)->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();

            $table->index('status_bayar');
            $table->index('waktu_bayar');
            $table->index(['status_bayar', 'waktu_bayar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};

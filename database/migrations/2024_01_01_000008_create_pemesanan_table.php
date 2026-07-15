<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelanggan_id')->constrained('pelanggan')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('jadwal_id')->constrained('jadwal_tayang')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('kode_booking', 20)->unique();
            $table->unsignedTinyInteger('jumlah_tiket');
            $table->decimal('total_harga', 12, 2);
            $table->decimal('diskon', 10, 2)->default(0.00);
            $table->decimal('harga_akhir', 12, 2);
            $table->unsignedInteger('poin_digunakan')->default(0);
            $table->unsignedInteger('poin_didapat')->default(0);
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'expired', 'refunded'])->default('pending');
            $table->string('token_tiket', 100)->nullable();
            $table->dateTime('token_expired_at')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_reason', 255)->nullable();
            $table->timestamps();

            $table->index('pelanggan_id');
            $table->index('jadwal_id');
            $table->index('status');
            $table->index(['jadwal_id', 'status']);
            $table->index('token_tiket');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemesanan');
    }
};

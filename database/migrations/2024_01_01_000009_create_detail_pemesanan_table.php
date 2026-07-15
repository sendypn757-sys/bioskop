<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pemesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemesanan_id')->constrained('pemesanan')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('kursi_id')->constrained('kursi')->restrictOnDelete()->cascadeOnUpdate();
            $table->decimal('harga_satuan', 10, 2);
            $table->enum('tipe_penonton', ['umum', 'pelajar', 'lansia', 'disabilitas', 'veteran'])->default('umum');
            $table->decimal('diskon_tipe', 5, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['pemesanan_id', 'kursi_id']);
            $table->index('kursi_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pemesanan');
    }
};

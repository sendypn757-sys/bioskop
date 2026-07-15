<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kursi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained('studio')->cascadeOnDelete()->cascadeOnUpdate();
            $table->char('baris', 1);
            $table->unsignedTinyInteger('nomor');
            $table->enum('tipe_kursi', ['reguler', 'couple', 'vip', 'disabilitas'])->default('reguler');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['studio_id', 'baris', 'nomor']);
            $table->index('tipe_kursi');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kursi');
    }
};

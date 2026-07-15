<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_tayang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_id')->constrained('film')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('studio_id')->constrained('studio')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('tanggal_tayang');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->decimal('harga_normal', 10, 2);
            $table->decimal('harga_weekend', 10, 2);
            $table->enum('format_tayang', ['2D', '3D', 'IMAX', '4DX', 'IMAX 3D'])->default('2D');
            $table->enum('bahasa_tayang', ['Indonesia', 'Subtitel', 'Inggris'])->default('Indonesia');
            $table->unsignedSmallInteger('sisa_kursi')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['studio_id', 'tanggal_tayang', 'jam_mulai']);
            $table->index('film_id');
            $table->index('tanggal_tayang');
            $table->index(['film_id', 'tanggal_tayang', 'is_active']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_tayang');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bioskop_id')->constrained('bioskop')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('nama_studio', 50);
            $table->enum('tipe', ['reguler', 'imax', '4dx', 'vip', 'premiere'])->default('reguler');
            $table->unsignedSmallInteger('kapasitas');
            $table->string('deskripsi', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['bioskop_id', 'nama_studio']);
            $table->index('tipe');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studio');
    }
};

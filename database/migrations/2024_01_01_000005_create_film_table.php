<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('film', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('judul_inggris', 200)->nullable();
            $table->string('genre', 100);
            $table->unsignedSmallInteger('durasi_menit');
            $table->enum('rating_usia', ['SU', '13+', '17+', '21+'])->default('SU');
            $table->string('bahasa', 50)->default('Indonesia');
            $table->string('sutradara', 150)->nullable();
            $table->string('pemeran_utama', 255)->nullable();
            $table->text('sinopsis')->nullable();
            $table->string('poster_url', 500)->nullable();
            $table->string('trailer_url', 500)->nullable();
            $table->date('tanggal_rilis');
            $table->date('tanggal_tayang_akhir')->nullable();
            $table->enum('status_tayang', ['akan_tayang', 'sedang_tayang', 'selesai'])->default('akan_tayang');
            $table->timestamps();

            $table->index('genre');
            $table->index('tanggal_rilis');
            $table->index('status_tayang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('film');
    }
};

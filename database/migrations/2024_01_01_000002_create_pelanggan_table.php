<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('no_telepon', 20)->unique();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->unsignedInteger('poin_reward')->default(0);
            $table->unsignedInteger('total_transaksi')->default(0);
            $table->timestamps();

            $table->unique('user_id');
            $table->index('poin_reward');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};

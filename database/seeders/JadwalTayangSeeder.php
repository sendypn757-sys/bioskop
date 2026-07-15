<?php

namespace Database\Seeders;

use App\Models\JadwalTayang;
use App\Models\Studio;
use Illuminate\Database\Seeder;

class JadwalTayangSeeder extends Seeder
{
    public function run(): void
    {
        $today    = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        $jadwals = [
            // Film 1 (Avengers) – Studio 1 CGV (id=1)
            ['film_id' => 1, 'studio_id' => 1, 'tanggal_tayang' => $today,    'jam_mulai' => '10:00', 'jam_selesai' => '12:30', 'harga_normal' => 55000, 'harga_weekend' => 75000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Indonesia'],
            ['film_id' => 1, 'studio_id' => 1, 'tanggal_tayang' => $today,    'jam_mulai' => '15:00', 'jam_selesai' => '17:30', 'harga_normal' => 55000, 'harga_weekend' => 75000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Subtitel'],
            ['film_id' => 1, 'studio_id' => 1, 'tanggal_tayang' => $today,    'jam_mulai' => '20:00', 'jam_selesai' => '22:30', 'harga_normal' => 55000, 'harga_weekend' => 75000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Indonesia'],
            // Film 1 – IMAX Hall (id=3)
            ['film_id' => 1, 'studio_id' => 3, 'tanggal_tayang' => $today,    'jam_mulai' => '13:00', 'jam_selesai' => '15:30', 'harga_normal' => 95000, 'harga_weekend' => 115000,'format_tayang' => 'IMAX', 'bahasa_tayang' => 'Indonesia'],
            ['film_id' => 1, 'studio_id' => 3, 'tanggal_tayang' => $tomorrow, 'jam_mulai' => '13:00', 'jam_selesai' => '15:30', 'harga_normal' => 95000, 'harga_weekend' => 115000,'format_tayang' => 'IMAX', 'bahasa_tayang' => 'Indonesia'],
            // Film 2 (Jumbo) – Studio 2 CGV (id=2)
            ['film_id' => 2, 'studio_id' => 2, 'tanggal_tayang' => $today,    'jam_mulai' => '09:00', 'jam_selesai' => '10:35', 'harga_normal' => 45000, 'harga_weekend' => 60000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Indonesia'],
            ['film_id' => 2, 'studio_id' => 2, 'tanggal_tayang' => $today,    'jam_mulai' => '14:00', 'jam_selesai' => '15:35', 'harga_normal' => 45000, 'harga_weekend' => 60000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Indonesia'],
            // Film 3 (Dark Mirror) – Studio 2 (id=2)
            ['film_id' => 3, 'studio_id' => 2, 'tanggal_tayang' => $today,    'jam_mulai' => '20:00', 'jam_selesai' => '21:58', 'harga_normal' => 55000, 'harga_weekend' => 75000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Subtitel'],
            // Film 4 (Laskar Pelangi) – Studio A CGV Surabaya (id=7)
            ['film_id' => 4, 'studio_id' => 7, 'tanggal_tayang' => $today,    'jam_mulai' => '13:00', 'jam_selesai' => '15:05', 'harga_normal' => 50000, 'harga_weekend' => 65000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Indonesia'],
            ['film_id' => 4, 'studio_id' => 7, 'tanggal_tayang' => $tomorrow, 'jam_mulai' => '13:00', 'jam_selesai' => '15:05', 'harga_normal' => 50000, 'harga_weekend' => 65000, 'format_tayang' => '2D',   'bahasa_tayang' => 'Indonesia'],
        ];

        foreach ($jadwals as $j) {
            $studio  = Studio::find($j['studio_id']);
            $jadwal  = JadwalTayang::create($j);
            $jadwal->update(['sisa_kursi' => $studio->kapasitas]);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            BioskopSeeder::class,
            StudioSeeder::class,
            KursiSeeder::class,
            FilmSeeder::class,
            JadwalTayangSeeder::class,
            PemesananSeeder::class,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Film;
use Illuminate\Database\Seeder;

class FilmSeeder extends Seeder
{
    public function run(): void
    {
        $films = [
            [
                'judul'          => 'Avengers: Doomsday',
                'judul_inggris'  => 'Avengers: Doomsday',
                'genre'          => 'Action, Sci-Fi',
                'durasi_menit'   => 150,
                'rating_usia'    => 'SU',
                'sutradara'      => 'Russo Brothers',
                'pemeran_utama'  => 'Robert Downey Jr., Chris Evans, Scarlett Johansson',
                'sinopsis'       => 'Para Avenger kembali bersatu menghadapi ancaman terbesar dari dimensi lain yang mengancam seluruh semesta.',
                'tanggal_rilis'  => '2025-05-01',
                'status_tayang'  => 'sedang_tayang',
            ],
            [
                'judul'          => 'Jumbo',
                'genre'          => 'Animation, Family',
                'durasi_menit'   => 95,
                'rating_usia'    => 'SU',
                'sutradara'      => 'Ryan Adriandhy',
                'sinopsis'       => 'Petualangan seekor gajah kecil bernama Jumbo yang mencari keluarga sejatinya di belantara Asia.',
                'tanggal_rilis'  => '2025-04-08',
                'status_tayang'  => 'sedang_tayang',
            ],
            [
                'judul'          => 'The Dark Mirror',
                'genre'          => 'Horror, Thriller',
                'durasi_menit'   => 118,
                'rating_usia'    => '17+',
                'sutradara'      => 'James Wan',
                'sinopsis'       => 'Sebuah cermin antik membawa teror bagi keluarga yang baru pindah rumah di pinggiran kota.',
                'tanggal_rilis'  => '2025-05-10',
                'status_tayang'  => 'sedang_tayang',
            ],
            [
                'judul'          => 'Laskar Pelangi: Reborn',
                'genre'          => 'Drama',
                'durasi_menit'   => 125,
                'rating_usia'    => '13+',
                'sutradara'      => 'Hanung Bramantyo',
                'sinopsis'       => 'Kisah inspiratif anak-anak Belitung yang kembali berjuang dua dekade kemudian.',
                'tanggal_rilis'  => '2025-04-25',
                'status_tayang'  => 'sedang_tayang',
            ],
            [
                'judul'          => 'Mission: Impossible 9',
                'judul_inggris'  => 'Mission: Impossible 9',
                'genre'          => 'Action, Thriller',
                'durasi_menit'   => 145,
                'rating_usia'    => '13+',
                'sutradara'      => 'Christopher McQuarrie',
                'pemeran_utama'  => 'Tom Cruise',
                'sinopsis'       => 'Ethan Hunt menghadapi misi paling berbahaya yang mengancam keselamatan dunia.',
                'tanggal_rilis'  => '2025-05-20',
                'status_tayang'  => 'akan_tayang',
            ],
        ];

        foreach ($films as $f) {
            Film::create($f);
        }
    }
}

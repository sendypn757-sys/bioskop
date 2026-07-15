<?php

namespace Database\Seeders;

use App\Models\Studio;
use Illuminate\Database\Seeder;

class StudioSeeder extends Seeder
{
    public function run(): void
    {
        $studios = [
            // CGV Grand Indonesia (bioskop_id=1)
            ['bioskop_id' => 1, 'nama_studio' => 'Studio 1',   'tipe' => 'reguler',  'kapasitas' => 50],
            ['bioskop_id' => 1, 'nama_studio' => 'Studio 2',   'tipe' => 'reguler',  'kapasitas' => 50],
            ['bioskop_id' => 1, 'nama_studio' => 'IMAX Hall',  'tipe' => 'imax',     'kapasitas' => 60],
            ['bioskop_id' => 1, 'nama_studio' => '4DX Studio', 'tipe' => '4dx',      'kapasitas' => 30],
            // XXI Senayan City (bioskop_id=2)
            ['bioskop_id' => 2, 'nama_studio' => 'Studio 1',   'tipe' => 'reguler',  'kapasitas' => 50],
            ['bioskop_id' => 2, 'nama_studio' => 'IMAX Hall',  'tipe' => 'imax',     'kapasitas' => 60],
            // CGV Tunjungan Plaza (bioskop_id=3)
            ['bioskop_id' => 3, 'nama_studio' => 'Studio A',   'tipe' => 'reguler',  'kapasitas' => 40],
            ['bioskop_id' => 3, 'nama_studio' => 'Studio B',   'tipe' => 'reguler',  'kapasitas' => 40],
        ];

        foreach ($studios as $s) {
            Studio::create($s);
        }
    }
}

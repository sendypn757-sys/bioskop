<?php

namespace Database\Seeders;

use App\Models\Bioskop;
use Illuminate\Database\Seeder;

class BioskopSeeder extends Seeder
{
    public function run(): void
    {
        $bioskop = [
            ['nama' => 'CGV Grand Indonesia',  'alamat' => 'Grand Indonesia Lt.8, Jl. MH Thamrin No.1',     'kota' => 'Jakarta',  'provinsi' => 'DKI Jakarta',  'no_telepon' => '02129228000', 'jam_operasional' => '10:00 - 23:00'],
            ['nama' => 'XXI Senayan City',      'alamat' => 'Senayan City Lt.7, Jl. Asia Afrika No.19',       'kota' => 'Jakarta',  'provinsi' => 'DKI Jakarta',  'no_telepon' => '02127806000', 'jam_operasional' => '10:00 - 23:00'],
            ['nama' => 'CGV Tunjungan Plaza',   'alamat' => 'Tunjungan Plaza 6 Lt.5, Jl. Basuki Rahmat',     'kota' => 'Surabaya', 'provinsi' => 'Jawa Timur',   'no_telepon' => '03181354000', 'jam_operasional' => '10:00 - 22:00'],
            ['nama' => 'CGV Transmart Bandung', 'alamat' => 'Transmart Lt.3, Jl. Gatot Subroto No.289',      'kota' => 'Bandung',  'provinsi' => 'Jawa Barat',   'no_telepon' => '02282888000', 'jam_operasional' => '10:00 - 22:00'],
            ['nama' => 'XXI Paragon Mall',      'alamat' => 'Paragon City Mall Lt.5, Jl. Pemuda No.118',     'kota' => 'Semarang', 'provinsi' => 'Jawa Tengah',  'no_telepon' => '02470240000', 'jam_operasional' => '10:00 - 22:00'],
        ];

        foreach ($bioskop as $b) {
            Bioskop::create($b);
        }
    }
}

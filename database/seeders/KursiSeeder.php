<?php

namespace Database\Seeders;

use App\Models\Studio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KursiSeeder extends Seeder
{
    public function run(): void
    {
        $studios = Studio::all();

        foreach ($studios as $studio) {
            $jumlahBaris   = 5;
            $kursiPerBaris = (int) ceil($studio->kapasitas / $jumlahBaris);
            $barisList     = range('A', chr(ord('A') + $jumlahBaris - 1));
            $kursiData     = [];
            $now           = now();

            foreach ($barisList as $idx => $baris) {
                // Baris D = couple, Baris E = vip
                $tipe = match ($baris) {
                    'D'     => 'couple',
                    'E'     => 'vip',
                    default => 'reguler',
                };

                for ($nomor = 1; $nomor <= $kursiPerBaris; $nomor++) {
                    $kursiData[] = [
                        'studio_id'  => $studio->id,
                        'baris'      => $baris,
                        'nomor'      => $nomor,
                        'tipe_kursi' => $tipe,
                        'is_active'  => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            DB::table('kursi')->insert($kursiData);

            // Update kapasitas sesuai total kursi yang dibuat
            $studio->update(['kapasitas' => count($kursiData)]);
        }
    }
}

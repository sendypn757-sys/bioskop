<?php

namespace Database\Seeders;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin
        User::create([
            'nama'      => 'Super Administrator',
            'email'     => 'superadmin@bioskop.id',
            'password'  => Hash::make('password123'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);

        // Admin Bioskop
        User::create([
            'nama'      => 'Admin CGV Grand Indonesia',
            'email'     => 'admin.cgv@bioskop.id',
            'password'  => Hash::make('password123'),
            'role'      => 'admin_bioskop',
            'is_active' => true,
        ]);

        // Pelanggan 1
        $u1 = User::create([
            'nama'      => 'Budi Santoso',
            'email'     => 'budi@gmail.com',
            'password'  => Hash::make('password123'),
            'role'      => 'pelanggan',
            'is_active' => true,
        ]);
        Pelanggan::create([
            'user_id'        => $u1->id,
            'no_telepon'     => '081234567890',
            'tanggal_lahir'  => '1995-03-15',
            'jenis_kelamin'  => 'L',
            'poin_reward'    => 500,
            'total_transaksi'=> 10,
        ]);

        // Pelanggan 2
        $u2 = User::create([
            'nama'      => 'Siti Rahayu',
            'email'     => 'siti@gmail.com',
            'password'  => Hash::make('password123'),
            'role'      => 'pelanggan',
            'is_active' => true,
        ]);
        Pelanggan::create([
            'user_id'        => $u2->id,
            'no_telepon'     => '082345678901',
            'tanggal_lahir'  => '1998-07-22',
            'jenis_kelamin'  => 'P',
            'poin_reward'    => 250,
            'total_transaksi'=> 5,
        ]);

        // Pelanggan 3
        $u3 = User::create([
            'nama'      => 'Ahmad Fauzi',
            'email'     => 'ahmad@gmail.com',
            'password'  => Hash::make('password123'),
            'role'      => 'pelanggan',
            'is_active' => true,
        ]);
        Pelanggan::create([
            'user_id'        => $u3->id,
            'no_telepon'     => '083456789012',
            'tanggal_lahir'  => '1993-11-08',
            'jenis_kelamin'  => 'L',
            'poin_reward'    => 1200,
            'total_transaksi'=> 24,
        ]);
    }
}

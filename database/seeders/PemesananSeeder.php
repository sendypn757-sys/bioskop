<?php

namespace Database\Seeders;

use App\Models\DetailPemesanan;
use App\Models\JadwalTayang;
use App\Models\Kursi;
use App\Models\Notifikasi;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PemesananSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil data yang diperlukan
        $pelanggan1 = Pelanggan::where('no_telepon', '081234567890')->first(); // Budi
        $pelanggan2 = Pelanggan::where('no_telepon', '082345678901')->first(); // Siti
        $pelanggan3 = Pelanggan::where('no_telepon', '083456789012')->first(); // Ahmad

        // Jadwal (Studio 1 CGV - film Avengers sesi 1)
        $jadwal1 = JadwalTayang::where('studio_id', 1)->where('jam_mulai', '10:00:00')->first();
        // Jadwal (IMAX - film Avengers)
        $jadwal2 = JadwalTayang::where('studio_id', 3)->where('jam_mulai', '13:00:00')->first();
        // Jadwal (Studio 2 - Jumbo)
        $jadwal3 = JadwalTayang::where('studio_id', 2)->where('jam_mulai', '09:00:00')->first();

        // Kursi Studio 1
        $kursiS1 = Kursi::where('studio_id', 1)->orderBy('baris')->orderBy('nomor')->get();
        // Kursi IMAX
        $kursiImax = Kursi::where('studio_id', 3)->orderBy('baris')->orderBy('nomor')->get();

        // ── Pemesanan 1: Budi – 2 kursi Avengers reguler (confirmed) ─────────
        DB::transaction(function () use ($pelanggan1, $jadwal1, $kursiS1) {
            $pem = Pemesanan::create([
                'pelanggan_id'   => $pelanggan1->id,
                'jadwal_id'      => $jadwal1->id,
                'kode_booking'   => 'TIX-' . now()->format('Ymd') . '-A001',
                'jumlah_tiket'   => 2,
                'total_harga'    => 110000,
                'diskon'         => 0,
                'harga_akhir'    => 110000,
                'poin_didapat'   => 22,
                'status'         => 'confirmed',
                'token_tiket'    => Str::uuid()->toString(),
                'token_expired_at' => now()->addHours(3),
            ]);

            DetailPemesanan::create(['pemesanan_id' => $pem->id, 'kursi_id' => $kursiS1[0]->id, 'harga_satuan' => 55000, 'tipe_penonton' => 'umum']);
            DetailPemesanan::create(['pemesanan_id' => $pem->id, 'kursi_id' => $kursiS1[1]->id, 'harga_satuan' => 55000, 'tipe_penonton' => 'umum']);

            $jadwal1->decrement('sisa_kursi', 2);

            Pembayaran::create([
                'pemesanan_id'   => $pem->id,
                'metode_bayar'   => 'e_wallet',
                'provider'       => 'GoPay',
                'nomor_referensi'=> 'GOPAY-TRX-001',
                'jumlah_bayar'   => 110000,
                'total_dibayar'  => 110000,
                'status_bayar'   => 'success',
                'waktu_bayar'    => now()->subHours(2),
                'payment_gateway'=> 'Midtrans',
            ]);

            Notifikasi::create([
                'user_id' => $pelanggan1->user_id,
                'judul'   => 'E-Tiket Siap – Avengers: Doomsday',
                'pesan'   => "Pembayaran TIK-{$pem->kode_booking} berhasil. Selamat menonton!",
                'tipe'    => 'pembayaran',
                'is_read' => true,
                'data'    => ['pemesanan_id' => $pem->id],
            ]);
        });

        // ── Pemesanan 2: Siti – 1 kursi Jumbo (pelajar, diskon 20%) ──────────
        DB::transaction(function () use ($pelanggan2, $jadwal3, $kursiS1) {
            $harga = 45000 * 0.8; // diskon pelajar 20%
            $pem = Pemesanan::create([
                'pelanggan_id'   => $pelanggan2->id,
                'jadwal_id'      => $jadwal3->id,
                'kode_booking'   => 'TIX-' . now()->format('Ymd') . '-B002',
                'jumlah_tiket'   => 1,
                'total_harga'    => 45000,
                'diskon'         => 9000,
                'harga_akhir'    => $harga,
                'poin_didapat'   => 7,
                'status'         => 'confirmed',
                'token_tiket'    => Str::uuid()->toString(),
                'token_expired_at' => now()->addHours(2),
            ]);

            // Kursi Studio 2
            $kursiStudio2 = Kursi::where('studio_id', 2)->first();
            DetailPemesanan::create(['pemesanan_id' => $pem->id, 'kursi_id' => $kursiStudio2->id, 'harga_satuan' => $harga, 'tipe_penonton' => 'pelajar', 'diskon_tipe' => 20]);

            $jadwal3->decrement('sisa_kursi', 1);

            Pembayaran::create([
                'pemesanan_id'   => $pem->id,
                'metode_bayar'   => 'qris',
                'provider'       => 'OVO',
                'nomor_referensi'=> 'QRIS-TRX-002',
                'jumlah_bayar'   => $harga,
                'total_dibayar'  => $harga,
                'status_bayar'   => 'success',
                'waktu_bayar'    => now()->subHours(3),
            ]);

            Notifikasi::create([
                'user_id' => $pelanggan2->user_id,
                'judul'   => 'E-Tiket Siap – Jumbo',
                'pesan'   => "Tiket Anda sudah dikonfirmasi. Selamat menonton Jumbo!",
                'tipe'    => 'pembayaran',
                'is_read' => false,
            ]);
        });

        // ── Pemesanan 3: Ahmad – 3 kursi Avengers IMAX (pending) ─────────────
        DB::transaction(function () use ($pelanggan3, $jadwal2, $kursiImax) {
            $pem = Pemesanan::create([
                'pelanggan_id'   => $pelanggan3->id,
                'jadwal_id'      => $jadwal2->id,
                'kode_booking'   => 'TIX-' . now()->format('Ymd') . '-C003',
                'jumlah_tiket'   => 3,
                'total_harga'    => 285000,
                'diskon'         => 0,
                'harga_akhir'    => 285000,
                'status'         => 'pending',
            ]);

            DetailPemesanan::create(['pemesanan_id' => $pem->id, 'kursi_id' => $kursiImax[0]->id, 'harga_satuan' => 95000, 'tipe_penonton' => 'umum']);
            DetailPemesanan::create(['pemesanan_id' => $pem->id, 'kursi_id' => $kursiImax[1]->id, 'harga_satuan' => 95000, 'tipe_penonton' => 'umum']);
            DetailPemesanan::create(['pemesanan_id' => $pem->id, 'kursi_id' => $kursiImax[2]->id, 'harga_satuan' => 95000, 'tipe_penonton' => 'umum']);

            $jadwal2->decrement('sisa_kursi', 3);

            Pembayaran::create([
                'pemesanan_id'   => $pem->id,
                'metode_bayar'   => 'transfer_bank',
                'jumlah_bayar'   => 285000,
                'total_dibayar'  => 285000,
                'status_bayar'   => 'pending',
                'waktu_expired'  => now()->addMinutes(15),
            ]);

            Notifikasi::create([
                'user_id' => $pelanggan3->user_id,
                'judul'   => 'Segera Bayar!',
                'pesan'   => "Pesanan {$pem->kode_booking} menunggu pembayaran. Bayar sebelum 15 menit!",
                'tipe'    => 'pemesanan',
                'is_read' => false,
            ]);
        });

        // ── Notifikasi promo ──────────────────────────────────────────────────
        foreach ([\App\Models\User::all()] as $users) {
            foreach ($users as $user) {
                if ($user->role === 'pelanggan') {
                    Notifikasi::create([
                        'user_id' => $user->id,
                        'judul'   => 'Promo Spesial Akhir Pekan!',
                        'pesan'   => 'Diskon 25% semua tiket IMAX setiap Sabtu & Minggu. Berlaku hingga akhir bulan.',
                        'tipe'    => 'promo',
                        'is_read' => false,
                    ]);
                }
            }
        }
    }
}

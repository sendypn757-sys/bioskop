<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetailPemesanan;
use App\Models\JadwalTayang;
use App\Models\Kursi;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PemesananController extends Controller
{
    /**
     * GET /api/pemesanan
     * Riwayat pemesanan pelanggan yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $pelanggan = $request->user()->pelanggan;

        if (! $pelanggan) {
            return response()->json(['success' => false, 'message' => 'Profil pelanggan tidak ditemukan.'], 404);
        }

        $pemesanan = Pemesanan::with([
            'jadwal.film',
            'jadwal.studio.bioskop',
            'pembayaran',
        ])
            ->byPelanggan($pelanggan->id)
            ->when($request->status, fn($q) => $q->byStatus($request->status))
            ->orderByDesc('created_at')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => $pemesanan,
        ]);
    }

    /**
     * GET /api/pemesanan/{id}
     * Detail pemesanan lengkap.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $pemesanan = Pemesanan::with([
            'jadwal.film',
            'jadwal.studio.bioskop',
            'detailPemesanan.kursi',
            'pembayaran',
            'pelanggan.user',
        ])->findOrFail($id);

        // Pastikan hanya pemilik atau admin yang bisa lihat
        $user = $request->user();
        if ($user->isPelanggan() && $pemesanan->pelanggan->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $pemesanan,
        ]);
    }

    /**
     * POST /api/pemesanan
     * Buat pemesanan baru.
     *
     * ALUR VALIDASI BERLAPIS:
     * Step 1 → Validasi input (jadwal_id, kursi_ids, tipe_penonton)
     * Step 2 → Cek jadwal aktif dan masih mendatang
     * Step 3 → Cek semua kursi milik studio yang benar
     * Step 4 → Cek tidak ada kursi yang sudah terisi (dengan DB lock)
     * Step 5 → Hitung harga, buat pemesanan + detail + pembayaran dalam transaksi
     */
    public function store(Request $request): JsonResponse
    {
        // ── Step 1: Validasi input ───────────────────────────────────────────
        $data = $request->validate([
            'jadwal_id'      => 'required|integer|exists:jadwal_tayang,id',
            'kursi_ids'      => 'required|array|min:1|max:10',
            'kursi_ids.*'    => 'integer|exists:kursi,id|distinct',
            'tipe_penonton'  => 'required|in:umum,pelajar,lansia,disabilitas,veteran',
            'metode_bayar'   => 'required|in:transfer_bank,kartu_kredit,kartu_debit,e_wallet,qris',
            'poin_digunakan' => 'sometimes|integer|min:0',
            'catatan'        => 'nullable|string|max:500',
        ]);

        $pelanggan = $request->user()->pelanggan;
        if (! $pelanggan) {
            return response()->json(['success' => false, 'message' => 'Profil pelanggan tidak ditemukan.'], 404);
        }

        // ── Step 2: Cek jadwal aktif ─────────────────────────────────────────
        $jadwal = JadwalTayang::aktif()->findOrFail($data['jadwal_id']);

        if ($jadwal->tanggal_tayang->isPast() && now()->format('H:i') > $jadwal->jam_mulai) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tayang sudah berlalu.',
            ], 422);
        }

        // ── Step 3: Cek kursi milik studio yang benar ────────────────────────
        $kursiIds       = $data['kursi_ids'];
        $validKursiCount = Kursi::where('studio_id', $jadwal->studio_id)
            ->whereIn('id', $kursiIds)
            ->aktif()
            ->count();

        if ($validKursiCount !== count($kursiIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Satu atau lebih kursi tidak valid untuk studio ini.',
            ], 422);
        }

        // ── Step 4 + 5: DB Transaction dengan locking ────────────────────────
        try {
            $result = DB::transaction(function () use ($data, $jadwal, $pelanggan, $kursiIds) {

                // Lock baris untuk mencegah race condition (concurrent booking)
                $kursiList = Kursi::whereIn('id', $kursiIds)
                    ->lockForUpdate()
                    ->get();

                // Cek kursi sudah terisi
                $terisi = DetailPemesanan::whereIn('kursi_id', $kursiIds)
                    ->whereHas('pemesanan', function ($q) use ($jadwal) {
                        $q->where('jadwal_id', $jadwal->id)
                          ->whereIn('status', ['pending', 'confirmed']);
                    })->pluck('kursi_id')->toArray();

                if (! empty($terisi)) {
                    return ['error' => 'Kursi ' . implode(', ', $terisi) . ' sudah terisi. Pilih kursi lain.'];
                }

                // Hitung harga
                $diskonPersen = match ($data['tipe_penonton']) {
                    'pelajar'    => 20,
                    'lansia'     => 25,
                    'disabilitas'=> 50,
                    'veteran'    => 30,
                    default      => 0,
                };

                $hargaDasar    = $jadwal->harga_berlaku;
                $hargaSatuan   = $hargaDasar * (1 - $diskonPersen / 100);
                $totalHarga    = $hargaSatuan * count($kursiIds);

                // Diskon poin (1 poin = Rp 100)
                $poinDigunakan = min($data['poin_digunakan'] ?? 0, $pelanggan->poin_reward);
                $diskonPoin    = $poinDigunakan * 100;
                $hargaAkhir    = max($totalHarga - $diskonPoin, 0);
                $poinDidapat   = (int) floor($hargaAkhir / 5000);

                // Buat pemesanan
                $pemesanan = Pemesanan::create([
                    'pelanggan_id'    => $pelanggan->id,
                    'jadwal_id'       => $jadwal->id,
                    'kode_booking'    => Pemesanan::generateKodeBooking(),
                    'jumlah_tiket'    => count($kursiIds),
                    'total_harga'     => $totalHarga,
                    'diskon'          => $diskonPoin,
                    'harga_akhir'     => $hargaAkhir,
                    'poin_digunakan'  => $poinDigunakan,
                    'poin_didapat'    => $poinDidapat,
                    'status'          => 'pending',
                    'catatan'         => $data['catatan'] ?? null,
                ]);

                // Buat detail (per kursi)
                foreach ($kursiList as $kursi) {
                    DetailPemesanan::create([
                        'pemesanan_id'  => $pemesanan->id,
                        'kursi_id'      => $kursi->id,
                        'harga_satuan'  => $hargaSatuan,
                        'tipe_penonton' => $data['tipe_penonton'],
                        'diskon_tipe'   => $diskonPersen,
                    ]);
                }

                // Kurangi sisa_kursi
                $jadwal->decrement('sisa_kursi', count($kursiIds));

                // Kurangi poin jika digunakan
                if ($poinDigunakan > 0) {
                    $pelanggan->kurangPoin($poinDigunakan);
                }

                // Buat pembayaran
                $pembayaran = Pembayaran::create([
                    'pemesanan_id'   => $pemesanan->id,
                    'metode_bayar'   => $data['metode_bayar'],
                    'jumlah_bayar'   => $hargaAkhir,
                    'total_dibayar'  => $hargaAkhir,
                    'status_bayar'   => 'pending',
                    'waktu_expired'  => now()->addMinutes(15),
                ]);

                // Notifikasi
                Notifikasi::create([
                    'user_id' => $pelanggan->user->id ?? $pelanggan->user_id,
                    'judul'   => 'Pemesanan Berhasil Dibuat',
                    'pesan'   => "Pesanan {$pemesanan->kode_booking} berhasil. Bayar sebelum 15 menit.",
                    'tipe'    => 'pemesanan',
                    'data'    => ['pemesanan_id' => $pemesanan->id, 'kode' => $pemesanan->kode_booking],
                ]);

                return compact('pemesanan', 'pembayaran');
            });

            if (isset($result['error'])) {
                return response()->json(['success' => false, 'message' => $result['error']], 409);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pemesanan berhasil dibuat. Segera lakukan pembayaran dalam 15 menit.',
                'data'    => $result['pemesanan']->load(['jadwal.film', 'detailPemesanan.kursi', 'pembayaran']),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/pemesanan/{id}/cancel
     * Batalkan pemesanan.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'alasan' => 'required|string|max:255',
        ]);

        $pemesanan = Pemesanan::findOrFail($id);
        $user      = $request->user();

        // Otorisasi: hanya pemilik atau admin
        if ($user->isPelanggan() && $pemesanan->pelanggan->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if (! in_array($pemesanan->status, ['pending', 'confirmed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Pemesanan tidak dapat dibatalkan (status: ' . $pemesanan->status . ').',
            ], 422);
        }

        DB::transaction(function () use ($pemesanan, $data) {
            $pemesanan->update([
                'status'           => 'cancelled',
                'cancelled_at'     => now(),
                'cancelled_reason' => $data['alasan'],
            ]);

            // Kembalikan sisa kursi
            $pemesanan->jadwal->increment('sisa_kursi', $pemesanan->jumlah_tiket);

            // Update pembayaran
            $pemesanan->pembayaran?->update(['status_bayar' => 'failed']);

            // Kembalikan poin jika ada
            if ($pemesanan->poin_digunakan > 0) {
                $pemesanan->pelanggan->tambahPoin($pemesanan->poin_digunakan);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Pemesanan berhasil dibatalkan.',
            'data'    => $pemesanan->fresh(),
        ]);
    }

    /**
     * GET /api/pemesanan/{id}/tiket
     * Tampilkan e-tiket (hanya jika confirmed).
     */
    public function tiket(Request $request, int $id): JsonResponse
    {
        $pemesanan = Pemesanan::with([
            'jadwal.film',
            'jadwal.studio.bioskop',
            'detailPemesanan.kursi',
            'pelanggan.user',
        ])->findOrFail($id);

        $user = $request->user();
        if ($user->isPelanggan() && $pemesanan->pelanggan->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($pemesanan->status !== 'confirmed') {
            return response()->json([
                'success' => false,
                'message' => 'E-tiket hanya tersedia untuk pemesanan yang sudah dikonfirmasi.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'kode_booking'  => $pemesanan->kode_booking,
                'token_tiket'   => $pemesanan->token_tiket,
                'expired_at'    => $pemesanan->token_expired_at,
                'film'          => $pemesanan->jadwal->film->judul,
                'bioskop'       => $pemesanan->jadwal->studio->bioskop->nama,
                'studio'        => $pemesanan->jadwal->studio->nama_studio,
                'tanggal'       => $pemesanan->jadwal->tanggal_tayang->format('d M Y'),
                'jam'           => $pemesanan->jadwal->jam_mulai,
                'format'        => $pemesanan->jadwal->format_tayang,
                'kursi'         => $pemesanan->detailPemesanan->map(fn($d) => [
                    'label'         => $d->kursi->label,
                    'tipe'          => $d->kursi->tipe_kursi,
                    'tipe_penonton' => $d->tipe_penonton,
                ]),
                'total_bayar'   => $pemesanan->harga_akhir,
            ],
        ]);
    }
}

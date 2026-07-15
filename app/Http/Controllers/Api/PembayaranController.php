<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembayaranController extends Controller
{
    /**
     * GET /api/pembayaran/{pemesanan_id}
     * Status pembayaran untuk pemesanan tertentu.
     */
    public function show(Request $request, int $pemesananId): JsonResponse
    {
        $pemesanan  = Pemesanan::with('pembayaran')->findOrFail($pemesananId);
        $user       = $request->user();

        if ($user->isPelanggan() && $pemesanan->pelanggan->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $pemesanan->pembayaran,
        ]);
    }

    /**
     * POST /api/pembayaran/konfirmasi
     * Konfirmasi pembayaran dari payment gateway (webhook / manual admin).
     *
     * ALUR VALIDASI BERLAPIS:
     * Step 1 → Validasi input (pemesanan_id, nomor_referensi, status)
     * Step 2 → Cek pemesanan dalam status pending
     * Step 3 → Cek pembayaran belum expired
     * Step 4 → Cek nomor_referensi belum digunakan
     * Step 5 → Update status, generate token tiket, kirim notifikasi
     */
    public function konfirmasi(Request $request): JsonResponse
    {
        // ── Step 1: Validasi input ───────────────────────────────────────────
        $data = $request->validate([
            'pemesanan_id'    => 'required|integer|exists:pemesanan,id',
            'nomor_referensi' => 'required|string|max:100',
            'status'          => 'required|in:success,failed',
            'provider'        => 'nullable|string|max:50',
            'raw_response'    => 'nullable|array',
        ]);

        // ── Step 2: Cek pemesanan pending ────────────────────────────────────
        $pemesanan = Pemesanan::with(['pembayaran', 'jadwal', 'pelanggan.user'])->findOrFail($data['pemesanan_id']);

        if ($pemesanan->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Pemesanan tidak dalam status pending (status: ' . $pemesanan->status . ').',
            ], 422);
        }

        $pembayaran = $pemesanan->pembayaran;
        if (! $pembayaran) {
            return response()->json(['success' => false, 'message' => 'Data pembayaran tidak ditemukan.'], 404);
        }

        // ── Step 3: Cek expired ──────────────────────────────────────────────
        if ($pembayaran->isExpired()) {
            DB::transaction(function () use ($pemesanan, $pembayaran) {
                $pemesanan->update(['status' => 'expired', 'cancelled_at' => now()]);
                $pembayaran->update(['status_bayar' => 'expired']);
                $pemesanan->jadwal->increment('sisa_kursi', $pemesanan->jumlah_tiket);
            });

            return response()->json([
                'success' => false,
                'message' => 'Batas waktu pembayaran telah habis. Pemesanan dibatalkan otomatis.',
            ], 422);
        }

        // ── Step 4: Cek duplikasi referensi ─────────────────────────────────
        $duplikat = Pembayaran::where('nomor_referensi', $data['nomor_referensi'])
            ->where('id', '!=', $pembayaran->id)
            ->exists();

        if ($duplikat) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor referensi pembayaran sudah digunakan.',
            ], 409);
        }

        // ── Step 5: Update dalam transaksi ───────────────────────────────────
        DB::transaction(function () use ($pemesanan, $pembayaran, $data) {
            if ($data['status'] === 'success') {
                $tokenTiket = Str::uuid()->toString();

                $pembayaran->update([
                    'nomor_referensi' => $data['nomor_referensi'],
                    'provider'        => $data['provider'] ?? null,
                    'status_bayar'    => 'success',
                    'waktu_bayar'     => now(),
                    'raw_response'    => $data['raw_response'] ?? null,
                ]);

                $pemesanan->update([
                    'status'           => 'confirmed',
                    'token_tiket'      => $tokenTiket,
                    'token_expired_at' => $pemesanan->jadwal->tanggal_tayang->toDateString()
                        . ' ' . $pemesanan->jadwal->jam_selesai,
                ]);

                // Tambah poin reward
                if ($pemesanan->poin_didapat > 0) {
                    $pemesanan->pelanggan->tambahPoin($pemesanan->poin_didapat);
                    $pemesanan->pelanggan->increment('total_transaksi');
                }

                // Notifikasi sukses
                Notifikasi::create([
                    'user_id' => $pemesanan->pelanggan->user_id,
                    'judul'   => 'Pembayaran Berhasil – E-Tiket Siap',
                    'pesan'   => "Pembayaran {$pemesanan->kode_booking} dikonfirmasi. E-tiket Anda siap.",
                    'tipe'    => 'pembayaran',
                    'data'    => ['pemesanan_id' => $pemesanan->id, 'token' => $tokenTiket],
                ]);
            } else {
                $pembayaran->update([
                    'nomor_referensi' => $data['nomor_referensi'],
                    'status_bayar'    => 'failed',
                ]);

                $pemesanan->update([
                    'status'           => 'cancelled',
                    'cancelled_at'     => now(),
                    'cancelled_reason' => 'Pembayaran gagal dari gateway.',
                ]);

                $pemesanan->jadwal->increment('sisa_kursi', $pemesanan->jumlah_tiket);
            }
        });

        return response()->json([
            'success' => true,
            'message' => $data['status'] === 'success'
                ? 'Pembayaran berhasil dikonfirmasi.'
                : 'Pembayaran gagal, pemesanan dibatalkan.',
            'data'    => $pemesanan->fresh()->load('pembayaran'),
        ]);
    }

    /**
     * GET /api/pembayaran/laporan  [admin]
     * Laporan pendapatan per periode.
     */
    public function laporan(Request $request): JsonResponse
    {
        $request->validate([
            'dari'  => 'required|date',
            'sampai'=> 'required|date|after_or_equal:dari',
        ]);

        $laporan = Pembayaran::with(['pemesanan.jadwal.film', 'pemesanan.jadwal.studio.bioskop'])
            ->success()
            ->whereBetween('waktu_bayar', [$request->dari . ' 00:00:00', $request->sampai . ' 23:59:59'])
            ->get();

        $total = $laporan->sum('jumlah_bayar');
        $totalTransaksi = $laporan->count();

        return response()->json([
            'success' => true,
            'data'    => [
                'periode'           => ['dari' => $request->dari, 'sampai' => $request->sampai],
                'total_transaksi'   => $totalTransaksi,
                'total_pendapatan'  => $total,
                'detail'            => $laporan,
            ],
        ]);
    }
}

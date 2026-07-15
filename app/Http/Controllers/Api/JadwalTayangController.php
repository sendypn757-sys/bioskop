<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JadwalTayang;
use App\Models\Kursi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JadwalTayangController extends Controller
{
    /**
     * GET /api/jadwal
     * Daftar jadwal (filter: film_id, tanggal, kota, format)
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'film_id'   => 'nullable|integer|exists:film,id',
            'tanggal'   => 'nullable|date',
            'kota'      => 'nullable|string',
            'format'    => 'nullable|in:2D,3D,IMAX,4DX',
        ]);

        $jadwal = JadwalTayang::with(['film', 'studio.bioskop'])
            ->aktif()
            ->when($request->film_id, fn($q) => $q->byFilm($request->film_id))
            ->when($request->tanggal, fn($q) => $q->whereDate('tanggal_tayang', $request->tanggal))
            ->when($request->format,  fn($q) => $q->where('format_tayang', $request->format))
            ->when($request->kota, function ($q) use ($request) {
                $q->whereHas('studio.bioskop', fn($b) => $b->where('kota', $request->kota));
            })
            ->mendatang()
            ->orderBy('tanggal_tayang')
            ->orderBy('jam_mulai')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $jadwal,
        ]);
    }

    /**
     * GET /api/jadwal/{id}
     * Detail jadwal + info sisa kursi
     */
    public function show(int $id): JsonResponse
    {
        $jadwal = JadwalTayang::with(['film', 'studio.bioskop'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $jadwal,
        ]);
    }

    /**
     * GET /api/jadwal/{id}/kursi
     * Denah kursi + status tersedia/terisi untuk jadwal tertentu
     */
    public function kursi(int $id): JsonResponse
    {
        $jadwal = JadwalTayang::findOrFail($id);

        // Eager load: ambil semua kursi + status pemesanan aktif
        $kursiTerisi = \DB::table('detail_pemesanan')
            ->join('pemesanan', 'pemesanan.id', '=', 'detail_pemesanan.pemesanan_id')
            ->where('pemesanan.jadwal_id', $id)
            ->whereIn('pemesanan.status', ['pending', 'confirmed'])
            ->pluck('detail_pemesanan.kursi_id')
            ->toArray();

        $kursi = Kursi::where('studio_id', $jadwal->studio_id)
            ->aktif()
            ->orderBy('baris')
            ->orderBy('nomor')
            ->get()
            ->map(function ($k) use ($kursiTerisi) {
                $k->status = in_array($k->id, $kursiTerisi) ? 'terisi' : 'tersedia';
                return $k;
            });

        // Kelompokkan per baris
        $grouped = $kursi->groupBy('baris');

        return response()->json([
            'success' => true,
            'data'    => [
                'jadwal'         => $jadwal->load(['film', 'studio.bioskop']),
                'denah_kursi'    => $grouped,
                'total_tersedia' => $kursi->where('status', 'tersedia')->count(),
                'total_terisi'   => $kursi->where('status', 'terisi')->count(),
            ],
        ]);
    }

    /**
     * POST /api/jadwal  [admin]
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'film_id'       => 'required|integer|exists:film,id',
            'studio_id'     => 'required|integer|exists:studio,id',
            'tanggal_tayang'=> 'required|date|after_or_equal:today',
            'jam_mulai'     => 'required|date_format:H:i',
            'jam_selesai'   => 'required|date_format:H:i|after:jam_mulai',
            'harga_normal'  => 'required|numeric|min:1000',
            'harga_weekend' => 'required|numeric|gte:harga_normal',
            'format_tayang' => 'required|in:2D,3D,IMAX,4DX,IMAX 3D',
            'bahasa_tayang' => 'required|in:Indonesia,Subtitel,Inggris',
        ]);

        // Cek bentrok jadwal di studio yang sama
        $bentrok = JadwalTayang::where('studio_id', $data['studio_id'])
            ->whereDate('tanggal_tayang', $data['tanggal_tayang'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('jam_mulai', [$data['jam_mulai'], $data['jam_selesai']])
                  ->orWhereBetween('jam_selesai', [$data['jam_mulai'], $data['jam_selesai']]);
            })->exists();

        if ($bentrok) {
            return response()->json([
                'success' => false,
                'message' => 'Studio sudah memiliki jadwal lain pada waktu yang dipilih.',
            ], 409);
        }

        // Isi sisa_kursi dari kapasitas studio
        $studio = \App\Models\Studio::findOrFail($data['studio_id']);
        $data['sisa_kursi'] = $studio->kapasitas;

        $jadwal = JadwalTayang::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal tayang berhasil ditambahkan.',
            'data'    => $jadwal->load(['film', 'studio.bioskop']),
        ], 201);
    }

    /**
     * DELETE /api/jadwal/{id}  [admin]
     */
    public function destroy(int $id): JsonResponse
    {
        $jadwal = JadwalTayang::findOrFail($id);

        if ($jadwal->pemesanan()->whereIn('status', ['pending', 'confirmed'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak dapat dihapus karena masih ada pemesanan aktif.',
            ], 409);
        }

        $jadwal->delete();

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }
}

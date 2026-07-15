<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kursi;
use App\Models\Studio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudioController extends Controller
{
    /**
     * GET /api/studio?bioskop_id=1
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'bioskop_id' => 'nullable|integer|exists:bioskop,id',
        ]);

        $studio = Studio::with('bioskop')
            ->aktif()
            ->when($request->bioskop_id, fn($q) => $q->where('bioskop_id', $request->bioskop_id))
            ->orderBy('bioskop_id')
            ->orderBy('nama_studio')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $studio,
        ]);
    }

    /**
     * GET /api/studio/{id}
     */
    public function show(int $id): JsonResponse
    {
        $studio = Studio::with(['bioskop', 'kursi' => fn($q) => $q->aktif()->orderBy('baris')->orderBy('nomor')])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $studio,
        ]);
    }

    /**
     * POST /api/studio  [admin]
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bioskop_id'  => 'required|integer|exists:bioskop,id',
            'nama_studio' => 'required|string|max:50',
            'tipe'        => 'required|in:reguler,imax,4dx,vip,premiere',
            'kapasitas'   => 'required|integer|min:10|max:500',
            'deskripsi'   => 'nullable|string|max:255',
        ]);

        // Cek nama studio unik dalam bioskop yang sama
        $exists = Studio::where('bioskop_id', $data['bioskop_id'])
            ->where('nama_studio', $data['nama_studio'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Nama studio sudah ada di bioskop ini.',
            ], 409);
        }

        $studio = Studio::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Studio berhasil ditambahkan.',
            'data'    => $studio->load('bioskop'),
        ], 201);
    }

    /**
     * PUT /api/studio/{id}  [admin]
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $studio = Studio::findOrFail($id);

        $data = $request->validate([
            'nama_studio' => 'sometimes|string|max:50',
            'tipe'        => 'sometimes|in:reguler,imax,4dx,vip,premiere',
            'kapasitas'   => 'sometimes|integer|min:10|max:500',
            'deskripsi'   => 'nullable|string|max:255',
            'is_active'   => 'sometimes|boolean',
        ]);

        $studio->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Studio berhasil diperbarui.',
            'data'    => $studio->fresh()->load('bioskop'),
        ]);
    }

    /**
     * POST /api/studio/{id}/generate-kursi  [admin]
     * Generate otomatis kursi sesuai kapasitas dan layout.
     */
    public function generateKursi(Request $request, int $id): JsonResponse
    {
        $studio = Studio::findOrFail($id);

        $data = $request->validate([
            'jumlah_baris'  => 'required|integer|min:1|max:26',
            'kursi_per_baris'=> 'required|integer|min:1|max:30',
            'baris_couple'  => 'nullable|array',   // mis: ["D","E"]
            'baris_vip'     => 'nullable|array',   // mis: ["F"]
        ]);

        if ($studio->kursi()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Studio sudah memiliki kursi. Hapus kursi lama terlebih dahulu.',
            ], 409);
        }

        $barisList     = range('A', chr(ord('A') + $data['jumlah_baris'] - 1));
        $barisCouple   = $data['baris_couple'] ?? [];
        $barisVip      = $data['baris_vip'] ?? [];
        $kursiData     = [];
        $now           = now();

        foreach ($barisList as $baris) {
            $tipe = match (true) {
                in_array($baris, $barisVip)    => 'vip',
                in_array($baris, $barisCouple) => 'couple',
                default                         => 'reguler',
            };

            for ($nomor = 1; $nomor <= $data['kursi_per_baris']; $nomor++) {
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

        DB::transaction(function () use ($studio, $kursiData) {
            Kursi::insert($kursiData);
            $studio->update(['kapasitas' => count($kursiData)]);
        });

        return response()->json([
            'success' => true,
            'message' => count($kursiData) . ' kursi berhasil digenerate.',
            'data'    => [
                'total_kursi'   => count($kursiData),
                'studio'        => $studio->fresh(),
            ],
        ], 201);
    }
}

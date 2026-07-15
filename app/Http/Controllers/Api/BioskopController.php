<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bioskop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BioskopController extends Controller
{
    /**
     * GET /api/bioskop
     * Daftar bioskop (filter: kota)
     */
    public function index(Request $request): JsonResponse
    {
        $bioskop = Bioskop::with('studio')
            ->aktif()
            ->when($request->kota, fn($q) => $q->byKota($request->kota))
            ->orderBy('nama')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $bioskop,
        ]);
    }

    /**
     * GET /api/bioskop/{id}
     * Detail bioskop + daftar studio
     */
    public function show(int $id): JsonResponse
    {
        $bioskop = Bioskop::with(['studio' => fn($q) => $q->aktif()])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $bioskop,
        ]);
    }

    /**
     * POST /api/bioskop  [admin]
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama'             => 'required|string|max:150',
            'alamat'           => 'required|string',
            'kota'             => 'required|string|max:100',
            'provinsi'         => 'required|string|max:100',
            'kode_pos'         => 'nullable|string|max:10',
            'no_telepon'       => 'nullable|string|max:20',
            'latitude'         => 'nullable|numeric|between:-90,90',
            'longitude'        => 'nullable|numeric|between:-180,180',
            'jam_operasional'  => 'nullable|string|max:50',
        ]);

        $bioskop = Bioskop::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Bioskop berhasil ditambahkan.',
            'data'    => $bioskop,
        ], 201);
    }

    /**
     * PUT /api/bioskop/{id}  [admin]
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $bioskop = Bioskop::findOrFail($id);

        $data = $request->validate([
            'nama'             => 'sometimes|string|max:150',
            'alamat'           => 'sometimes|string',
            'kota'             => 'sometimes|string|max:100',
            'provinsi'         => 'sometimes|string|max:100',
            'no_telepon'       => 'nullable|string|max:20',
            'jam_operasional'  => 'nullable|string|max:50',
            'is_active'        => 'sometimes|boolean',
        ]);

        $bioskop->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Bioskop berhasil diperbarui.',
            'data'    => $bioskop->fresh(),
        ]);
    }

    /**
     * DELETE /api/bioskop/{id}  [super_admin]
     */
    public function destroy(int $id): JsonResponse
    {
        $bioskop = Bioskop::findOrFail($id);

        if ($bioskop->studio()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Bioskop tidak dapat dihapus karena masih memiliki studio.',
            ], 409);
        }

        $bioskop->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bioskop berhasil dihapus.',
        ]);
    }

    /**
     * GET /api/bioskop/kota
     * Daftar kota yang memiliki bioskop aktif
     */
    public function kotaList(): JsonResponse
    {
        $kota = Bioskop::aktif()
            ->distinct()
            ->orderBy('kota')
            ->pluck('kota');

        return response()->json([
            'success' => true,
            'data'    => $kota,
        ]);
    }
}

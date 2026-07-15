<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Film;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilmController extends Controller
{
    /**
     * GET /api/film
     * Daftar film (filter: status, genre, rating)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Film::query();

        if ($request->filled('status')) {
            $query->where('status_tayang', $request->status);
        }
        if ($request->filled('genre')) {
            $query->byGenre($request->genre);
        }
        if ($request->filled('rating')) {
            $query->byRating($request->rating);
        }

        $film = $query->orderByDesc('tanggal_rilis')->paginate(12);

        return response()->json([
            'success' => true,
            'data'    => $film,
        ]);
    }

    /**
     * GET /api/film/{id}
     * Detail film + jadwal tersedia
     */
    public function show(int $id): JsonResponse
    {
        $film = Film::with(['jadwalTayang' => function ($q) {
            $q->aktif()->mendatang()
              ->with(['studio.bioskop'])
              ->orderBy('tanggal_tayang')
              ->orderBy('jam_mulai');
        }])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $film,
        ]);
    }

    /**
     * POST /api/film  [admin]
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'judul'                 => 'required|string|max:200',
            'judul_inggris'         => 'nullable|string|max:200',
            'genre'                 => 'required|string|max:100',
            'durasi_menit'          => 'required|integer|min:30|max:360',
            'rating_usia'           => 'required|in:SU,13+,17+,21+',
            'bahasa'                => 'sometimes|string|max:50',
            'sutradara'             => 'nullable|string|max:150',
            'pemeran_utama'         => 'nullable|string|max:255',
            'sinopsis'              => 'nullable|string',
            'poster_url'            => 'nullable|url|max:500',
            'trailer_url'           => 'nullable|url|max:500',
            'tanggal_rilis'         => 'required|date',
            'tanggal_tayang_akhir'  => 'nullable|date|after:tanggal_rilis',
            'status_tayang'         => 'sometimes|in:akan_tayang,sedang_tayang,selesai',
        ]);

        $film = Film::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Film berhasil ditambahkan.',
            'data'    => $film,
        ], 201);
    }

    /**
     * PUT /api/film/{id}  [admin]
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $film = Film::findOrFail($id);

        $data = $request->validate([
            'judul'                 => 'sometimes|string|max:200',
            'genre'                 => 'sometimes|string|max:100',
            'durasi_menit'          => 'sometimes|integer|min:30|max:360',
            'rating_usia'           => 'sometimes|in:SU,13+,17+,21+',
            'sinopsis'              => 'nullable|string',
            'poster_url'            => 'nullable|url|max:500',
            'tanggal_rilis'         => 'sometimes|date',
            'tanggal_tayang_akhir'  => 'nullable|date',
            'status_tayang'         => 'sometimes|in:akan_tayang,sedang_tayang,selesai',
        ]);

        $film->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Film berhasil diperbarui.',
            'data'    => $film->fresh(),
        ]);
    }

    /**
     * DELETE /api/film/{id}  [super_admin]
     */
    public function destroy(int $id): JsonResponse
    {
        $film = Film::findOrFail($id);

        if ($film->jadwalTayang()->aktif()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Film tidak dapat dihapus karena masih memiliki jadwal aktif.',
            ], 409);
        }

        $film->delete();

        return response()->json([
            'success' => true,
            'message' => 'Film berhasil dihapus.',
        ]);
    }

    /**
     * GET /api/film/sedang-tayang
     */
    public function sedangTayang(): JsonResponse
    {
        $film = Film::sedangTayang()
            ->orderByDesc('tanggal_rilis')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $film,
        ]);
    }
}

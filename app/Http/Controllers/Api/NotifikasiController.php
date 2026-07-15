<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    /**
     * GET /api/notifikasi
     * Daftar notifikasi milik user yang login.
     */
    public function index(Request $request): JsonResponse
    {
        $notifikasi = Notifikasi::byUser($request->user()->id)
            ->when($request->tipe,   fn($q) => $q->byTipe($request->tipe))
            ->when($request->unread, fn($q) => $q->belumDibaca())
            ->orderByDesc('created_at')
            ->paginate(20);

        $unreadCount = Notifikasi::byUser($request->user()->id)->belumDibaca()->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => $notifikasi,
        ]);
    }

    /**
     * POST /api/notifikasi/{id}/read
     * Tandai satu notifikasi sudah dibaca.
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        $notifikasi = Notifikasi::findOrFail($id);

        if ($notifikasi->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $notifikasi->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'data'    => $notifikasi->fresh(),
        ]);
    }

    /**
     * POST /api/notifikasi/read-all
     * Tandai semua notifikasi sudah dibaca.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $updated = Notifikasi::byUser($request->user()->id)
            ->belumDibaca()
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "{$updated} notifikasi ditandai sudah dibaca.",
        ]);
    }

    /**
     * DELETE /api/notifikasi/{id}
     * Hapus notifikasi milik user.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $notifikasi = Notifikasi::findOrFail($id);

        if ($notifikasi->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $notifikasi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil dihapus.',
        ]);
    }
}

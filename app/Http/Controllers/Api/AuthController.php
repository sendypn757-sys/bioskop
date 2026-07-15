<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     * Registrasi pelanggan baru.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama'        => 'required|string|max:100',
            'email'       => 'required|email|unique:users,email',
            'password'    => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'no_telepon'  => 'required|string|max:20|unique:pelanggan,no_telepon',
            'tanggal_lahir' => 'nullable|date|before:today',
            'jenis_kelamin' => 'nullable|in:L,P',
        ]);

        $result = DB::transaction(function () use ($data) {
            $user = User::create([
                'nama'     => $data['nama'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
                'role'     => 'pelanggan',
            ]);

            $pelanggan = Pelanggan::create([
                'user_id'        => $user->id,
                'no_telepon'     => $data['no_telepon'],
                'tanggal_lahir'  => $data['tanggal_lahir'] ?? null,
                'jenis_kelamin'  => $data['jenis_kelamin'] ?? null,
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return compact('user', 'pelanggan', 'token');
        });

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil.',
            'data'    => [
                'user'      => $result['user'],
                'pelanggan' => $result['pelanggan'],
                'token'     => $result['token'],
                'token_type'=> 'Bearer',
            ],
        ], 201);
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::with('pelanggan')->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
            ], 403);
        }

        $user->tokens()->delete(); // Hapus token lama
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data'    => [
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * GET /api/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('pelanggan');

        return response()->json([
            'success' => true,
            'data'    => $user,
        ]);
    }

    /**
     * PUT /api/auth/profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nama'          => 'sometimes|string|max:100',
            'no_telepon'    => 'sometimes|string|max:20|unique:pelanggan,no_telepon,' . $user->pelanggan?->id,
            'tanggal_lahir' => 'sometimes|nullable|date',
            'jenis_kelamin' => 'sometimes|nullable|in:L,P',
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->update(array_filter(['nama' => $data['nama'] ?? null]));

            if ($user->pelanggan) {
                $user->pelanggan->update(array_filter([
                    'no_telepon'     => $data['no_telepon'] ?? null,
                    'tanggal_lahir'  => $data['tanggal_lahir'] ?? null,
                    'jenis_kelamin'  => $data['jenis_kelamin'] ?? null,
                ]));
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data'    => $user->fresh()->load('pelanggan'),
        ]);
    }
}

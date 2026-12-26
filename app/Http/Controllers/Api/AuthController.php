<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * Login user.
     *
     * Mengembalikan access token JWT yang berlaku 60 menit. Endpoint ini publik.
     */
    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->validated());

        // Pesan sama untuk email tidak terdaftar maupun password salah
        if (! $token) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        return $this->tokenResponse($token);
    }

    /**
     * Profil user yang sedang login.
     *
     * Membutuhkan header `Authorization: Bearer <token>`.
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * Perbarui access token.
     *
     * Endpoint publik; token lama yang masih valid ditukar dengan token baru.
     */
    #[Response(401, 'Token tidak ada, rusak, sudah di-blacklist, atau melewati batas refresh', type: 'array{message: string}')]
    public function refresh()
    {
        return $this->tokenResponse(auth('api')->refresh());
    }

    /**
     * Logout user.
     *
     * Token yang dipakai langsung di-blacklist dan tidak bisa dipakai lagi.
     */
    public function logout()
    {
        auth('api')->logout();

        return response()->noContent();
    }

    private function tokenResponse(string $token): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ]);
    }
}

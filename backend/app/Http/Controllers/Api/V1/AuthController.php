<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseApiController
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return $this->errorResponse(
                'Email atau password yang Anda masukkan salah.',
                ['auth' => ['Kredensial tidak cocok dengan data kami.']],
                'INVALID_CREDENTIALS',
                401
            );
        }

        if (!$user->is_active) {
            return $this->errorResponse(
                'Akun Anda dinonaktifkan. Silakan hubungi Kepala Gudang.',
                ['account' => ['Akun dinonaktifkan.']],
                'ACCOUNT_INACTIVE',
                403
            );
        }

        $deviceName = $validated['device_name'] ?? 'Web / API Client';
        $token = $user->createToken($deviceName)->plainTextToken;

        $this->auditLogService->log('auth.login', $user, null, ['device_name' => $deviceName], $user, $request);

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'phone' => $user->phone,
            ],
        ], 'Login berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['supplierProfile', 'customerProfile', 'driverProfile']);

        return $this->successResponse([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'profile' => $user->supplierProfile ?: ($user->customerProfile ?: $user->driverProfile),
        ], 'Informasi pengguna berhasil dimuat');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return $this->successResponse([], 'Logout berhasil', 200);
    }

    public function tokens(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()->get(['id', 'name', 'last_used_at', 'created_at']);

        return $this->successResponse($tokens, 'Daftar token berhasil dimuat');
    }

    public function revokeToken(Request $request, $tokenId): JsonResponse
    {
        $deleted = $request->user()->tokens()->where('id', $tokenId)->delete();

        if (!$deleted) {
            return $this->errorResponse('Token tidak ditemukan.', [], 'NOT_FOUND', 404);
        }

        return $this->successResponse([], 'Token berhasil dicabut', 200);
    }
}

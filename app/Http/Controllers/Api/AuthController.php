<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil',
            'data' => $this->authPayload($request, $result),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => $this->authPayload($request, $result),
        ]);
    }

    public function loginGoogle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'displayName' => ['sometimes', 'nullable', 'string', 'max:255'],
            'display_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'photoUrl' => ['sometimes', 'nullable', 'url', 'max:255'],
            'photo_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ]);

        $result = $this->authService->loginWithGoogle([
            'email' => strtolower(trim((string) $data['email'])),
            'display_name' => trim((string) ($data['display_name'] ?? $data['displayName'] ?? 'User')),
            'photo_url' => $data['photo_url'] ?? $data['photoUrl'] ?? null,
            'device_name' => $data['device_name'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login Google berhasil',
            'data' => $this->authPayload($request, $result),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Session masih aktif',
            'data' => $this->userPayload($request, $request->user()) + [
                'token' => $request->bearerToken(),
                'token_type' => 'Bearer',
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
            'data' => [],
        ]);
    }

    /**
     * @param array{user: \App\Models\User, token: string} $result
     * @return array<string, mixed>
     */
    private function authPayload(Request $request, array $result): array
    {
        return $this->userPayload($request, $result['user']) + [
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'sessionId' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(Request $request, \App\Models\User $user): array
    {
        $resource = (new UserResource($user))->resolve($request);

        return $resource + [
            'displayName' => $resource['display_name'] ?? '',
            'photoUrl' => $resource['photo_url'] ?? null,
            'merchantType' => $resource['merchant_type'] ?? null,
        ];
    }
}

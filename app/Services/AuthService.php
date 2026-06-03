<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        $user = User::create([
            'display_name' => $data['display_name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'photo_url' => $data['photo_url'] ?? null,
            'role' => $data['role'] ?? 'user',
            'merchant_type' => $data['merchant_type'] ?? null,
        ]);

        return [
            'user' => $user,
            'token' => $this->createToken($user, $data['device_name'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return [
            'user' => $user,
            'token' => $this->createToken($user, $credentials['device_name'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string}
     */
    public function loginWithGoogle(array $data): array
    {
        $user = User::firstOrCreate(
            ['email' => $data['email']],
            [
                'display_name' => $data['display_name'],
                'password' => Hash::make(Str::random(32)),
                'phone' => null,
                'photo_url' => $data['photo_url'] ?? null,
                'role' => 'user',
            ],
        );

        $updates = [];
        if (! empty($data['display_name']) && $user->display_name !== $data['display_name']) {
            $updates['display_name'] = $data['display_name'];
        }
        if (! empty($data['photo_url']) && $user->photo_url !== $data['photo_url']) {
            $updates['photo_url'] = $data['photo_url'];
        }
        if ($updates !== []) {
            $user->forceFill($updates)->save();
        }

        return [
            'user' => $user,
            'token' => $this->createToken($user, $data['device_name'] ?? null),
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    private function createToken(User $user, ?string $deviceName): string
    {
        return $user->createToken($deviceName ?: 'flutter-mobile')->plainTextToken;
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OwnerProfileService
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function profile(User $user): array
    {
        $this->ownerContext->ownerId($user);
        $this->ensureUsersTable();

        return $this->profilePayload($user->fresh() ?? $user);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateProfile(User $user, array $data): array
    {
        $this->ownerContext->ownerId($user);
        $this->ensureUsersTable();

        $displayName = trim((string) ($data['display_name'] ?? $data['displayName'] ?? ''));
        if ($displayName === '') {
            throw new RuntimeException('Nama wajib diisi', 400);
        }

        $attributes = [];
        $this->assignIfColumnExists($attributes, 'display_name', $displayName);
        $this->assignIfColumnExists($attributes, 'phone', $this->nullableString($data['phone'] ?? null));
        $this->assignIfColumnExists($attributes, 'address', $this->nullableString($data['address'] ?? null));
        $this->assignIfColumnExists(
            $attributes,
            'photo_url',
            $this->nullableString($data['photo_url'] ?? $data['photoUrl'] ?? null),
        );

        if (Schema::hasColumn('users', 'updated_at')) {
            $attributes['updated_at'] = now();
        }

        $user->forceFill($attributes)->save();

        return $this->profilePayload($user->fresh() ?? $user);
    }

    /**
     * @return array<string, mixed>
     */
    private function profilePayload(User $user): array
    {
        return [
            'id' => (string) $user->id,
            'email' => (string) ($user->email ?? ''),
            'displayName' => (string) ($user->display_name ?? 'Owner'),
            'phone' => Schema::hasColumn('users', 'phone') ? $user->phone : null,
            'address' => Schema::hasColumn('users', 'address') ? $user->address : null,
            'photoUrl' => Schema::hasColumn('users', 'photo_url') ? $user->photo_url : null,
            'role' => (string) ($user->role ?? 'owner'),
            'statusLabel' => 'Premium Owner',
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assignIfColumnExists(array &$attributes, string $column, mixed $value): void
    {
        if (Schema::hasColumn('users', $column)) {
            $attributes[$column] = $value;
        }
    }

    private function nullableString(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }

    private function ensureUsersTable(): void
    {
        if (! Schema::hasTable('users')) {
            throw new RuntimeException('Tabel users belum tersedia', 500);
        }
    }
}

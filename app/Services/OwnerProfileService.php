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
        $this->assignIfColumnExists(
            $attributes,
            'ktp_photo',
            $this->nullableString($data['ktp_photo'] ?? $data['ktpPhoto'] ?? null),
        );

        $phone = $this->nullableString($attributes['phone'] ?? $user->phone ?? null);
        $address = $this->nullableString($attributes['address'] ?? $user->address ?? null);
        $ktpPhoto = $this->nullableString($attributes['ktp_photo'] ?? $user->ktp_photo ?? null);
        $isComplete = $displayName !== '' && $phone !== null && $address !== null && $ktpPhoto !== null;
        $currentStatus = (string) ($user->owner_verification_status ?? 'draft');

        if (Schema::hasColumn('users', 'owner_verification_status')) {
            if ($isComplete && in_array($currentStatus, ['draft', 'rejected'], true)) {
                $attributes['owner_verification_status'] = 'pending';
                $attributes['owner_verification_submitted_at'] = now();
                $attributes['owner_verification_verified_at'] = null;
                $attributes['owner_verification_verified_by'] = null;
                $attributes['owner_verification_rejection_reason'] = null;
            } elseif (! $isComplete && $currentStatus !== 'approved') {
                $attributes['owner_verification_status'] = 'draft';
                $attributes['owner_verification_submitted_at'] = null;
                $attributes['owner_verification_verified_at'] = null;
                $attributes['owner_verification_verified_by'] = null;
                $attributes['owner_verification_rejection_reason'] = null;
            } elseif ($currentStatus === 'approved' && $ktpPhoto !== $this->nullableString($user->ktp_photo ?? null)) {
                $attributes['owner_verification_status'] = 'pending';
                $attributes['owner_verification_submitted_at'] = now();
                $attributes['owner_verification_verified_at'] = null;
                $attributes['owner_verification_verified_by'] = null;
                $attributes['owner_verification_rejection_reason'] = null;
            }
        }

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
            'ktpPhoto' => Schema::hasColumn('users', 'ktp_photo') ? $user->ktp_photo : null,
            'role' => (string) ($user->role ?? 'owner'),
            'ownerVerificationStatus' => $this->verificationStatus($user),
            'ownerVerificationSubmittedAt' => Schema::hasColumn('users', 'owner_verification_submitted_at')
                ? optional($user->owner_verification_submitted_at)->toISOString()
                : null,
            'ownerVerificationVerifiedAt' => Schema::hasColumn('users', 'owner_verification_verified_at')
                ? optional($user->owner_verification_verified_at)->toISOString()
                : null,
            'ownerVerificationRejectionReason' => Schema::hasColumn('users', 'owner_verification_rejection_reason')
                ? $user->owner_verification_rejection_reason
                : null,
            'statusLabel' => $this->statusLabel($this->verificationStatus($user)),
        ];
    }

    private function verificationStatus(User $user): string
    {
        if (! Schema::hasColumn('users', 'owner_verification_status')) {
            return 'approved';
        }

        $status = (string) ($user->owner_verification_status ?? 'draft');

        return in_array($status, ['draft', 'pending', 'approved', 'rejected'], true)
            ? $status
            : 'draft';
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu Verifikasi Admin',
            'approved' => 'Owner Terverifikasi',
            'rejected' => 'Verifikasi Ditolak',
            default => 'Profil Belum Lengkap',
        };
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

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OwnerContextService
{
    public function requireOwner(User $user): void
    {
        $role = strtolower((string) ($user->role ?? ''));
        if (! in_array($role, ['owner', 'admin'], true)) {
            throw new RuntimeException('Forbidden: hanya owner yang bisa akses', 403);
        }
    }

    public function ownerId(User $user): string
    {
        $this->requireOwner($user);

        return (string) $user->id;
    }

    public function requireVerifiedOwner(User $user): void
    {
        $this->requireOwner($user);

        if (strtolower((string) ($user->role ?? '')) === 'admin') {
            return;
        }

        if (! Schema::hasColumn('users', 'owner_verification_status')) {
            return;
        }

        $status = (string) ($user->owner_verification_status ?? 'draft');
        if ($status === 'approved') {
            return;
        }

        throw new RuntimeException(match ($status) {
            'pending' => 'Profil sedang menunggu verifikasi admin.',
            'rejected' => 'Profil owner ditolak. Perbaiki profil dan upload ulang KTP.',
            default => 'Lengkapi profil owner dan upload foto KTP terlebih dahulu.',
        }, 403);
    }
}

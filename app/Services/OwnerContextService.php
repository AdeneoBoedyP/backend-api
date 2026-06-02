<?php

namespace App\Services;

use App\Models\User;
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
}

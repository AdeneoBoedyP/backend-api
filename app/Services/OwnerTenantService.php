<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OwnerTenantService
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function tenants(User $user, ?string $status = null): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTables();

        $query = $this->tenantQuery($ownerId);

        $status = strtolower(trim((string) $status));
        if ($status !== '' && in_array($status, ['active', 'approved', 'pending', 'rejected', 'cancelled', 'completed'], true)) {
            $query->where('rr.status', $status);
        }

        return $query
            ->orderByDesc('rr.registered_at')
            ->orderBy('k.title')
            ->orderBy('r.room_number')
            ->get()
            ->map(fn (object $row): array => $this->tenantPayload($row))
            ->all();
    }

    public function tenantTablesAvailable(): bool
    {
        foreach (['users', 'room_registrations', 'kos_rooms', 'kos_listings'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function tenant(User $user, string $registrationId): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTables();

        $row = $this->tenantQuery($ownerId)
            ->where('rr.id', $registrationId)
            ->first();

        if (! $row) {
            throw new RuntimeException('Registrasi penghuni tidak ditemukan', 404);
        }

        return $this->tenantPayload($row);
    }

    public function approve(User $user, string $registrationId): bool
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTables();

        $row = $this->findRegistrationForOwner($ownerId, $registrationId);
        if (! $row) {
            throw new RuntimeException('Registrasi penghuni tidak ditemukan', 404);
        }

        if ((string) $row->status !== 'pending') {
            throw new RuntimeException('Hanya registrasi yang menunggu persetujuan yang bisa diperbarui', 400);
        }

        $updates = [
            'status' => 'approved',
            'start_date' => now()->toDateString(),
            'updated_at' => now(),
        ];
        $this->assignIfColumnExists($updates, 'reviewed_by', (string) $user->id);
        $this->assignIfColumnExists($updates, 'reviewed_at', now());

        DB::table('room_registrations')
            ->where('id', $registrationId)
            ->update($updates);

        return true;
    }

    public function reject(User $user, string $registrationId): bool
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTables();

        $row = $this->findRegistrationForOwner($ownerId, $registrationId);
        if (! $row) {
            throw new RuntimeException('Registrasi penghuni tidak ditemukan', 404);
        }

        if ((string) $row->status !== 'pending') {
            throw new RuntimeException('Hanya registrasi yang menunggu persetujuan yang bisa diperbarui', 400);
        }

        DB::transaction(function () use ($registrationId, $row, $user): void {
            $updates = [
                'status' => 'rejected',
                'updated_at' => now(),
            ];
            $this->assignIfColumnExists($updates, 'reviewed_by', (string) $user->id);
            $this->assignIfColumnExists($updates, 'reviewed_at', now());

            DB::table('room_registrations')
                ->where('id', $registrationId)
                ->update($updates);

            DB::table('kos_rooms')
                ->where('id', (string) $row->room_id)
                ->update(['status' => 'available']);
        });

        return true;
    }

    private function findRegistrationForOwner(string $ownerId, string $registrationId): ?object
    {
        return DB::table('room_registrations as rr')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->select('rr.status', 'rr.room_id')
            ->where('rr.id', $registrationId)
            ->where('k.owner_id', $ownerId)
            ->first();
    }

    private function tenantQuery(string $ownerId)
    {
        $displayNameSelect = Schema::hasColumn('users', 'display_name')
            ? 'u.display_name'
            : DB::raw("'User' as display_name");
        $accessCodeSelect = Schema::hasColumn('kos_listings', 'access_code')
            ? 'k.access_code'
            : DB::raw("'' as access_code");

        return DB::table('room_registrations as rr')
            ->join('users as u', 'u.id', '=', 'rr.user_id')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('k.owner_id', $ownerId)
            ->select([
                'rr.id as registration_id',
                'rr.user_id',
                'rr.kos_id',
                'rr.status',
                'rr.start_date',
                'rr.end_date',
                'rr.registered_at',
                $displayNameSelect,
                'u.email',
                'k.title as kos_name',
                $accessCodeSelect,
                'r.room_number',
                'r.room_type',
                'r.price_per_month',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function tenantPayload(object $row): array
    {
        return [
            'registrationId' => (string) $row->registration_id,
            'userId' => (string) $row->user_id,
            'name' => (string) ($row->display_name ?? 'User'),
            'email' => (string) ($row->email ?? ''),
            'kosId' => (string) $row->kos_id,
            'kosName' => (string) ($row->kos_name ?? ''),
            'kosAccessCode' => (string) ($row->access_code ?? ''),
            'roomNumber' => (string) ($row->room_number ?? ''),
            'roomType' => (string) ($row->room_type ?? ''),
            'roomPrice' => (float) ($row->price_per_month ?? 0),
            'status' => (string) ($row->status ?? 'active'),
            'startDate' => $row->start_date ? (string) $row->start_date : null,
            'endDate' => $row->end_date ? (string) $row->end_date : null,
            'registeredAt' => $row->registered_at ? (string) $row->registered_at : null,
        ];
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function assignIfColumnExists(array &$attributes, string $column, mixed $value): void
    {
        if (Schema::hasColumn('room_registrations', $column)) {
            $attributes[$column] = $value;
        }
    }

    private function ensureTables(): void
    {
        foreach (['users', 'room_registrations', 'kos_rooms', 'kos_listings'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia", 500);
            }
        }
    }
}

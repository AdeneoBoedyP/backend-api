<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class OwnerRoomService
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
    ) {
    }

    /**
     * Get all facilities
     *
     * @return array<int, array<string, mixed>>
     */
    public function facilities(): array
    {
        $this->ensureTable('facilities');

        return DB::table('facilities')
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
            ])
            ->all();
    }

    /**
     * Get all rooms for a listing
     *
     * @return array<int, array<string, mixed>>
     */
    public function rooms(User $user, string $kosId, ?string $status = null): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTable('kos_rooms');
        $this->ensureTable('kos_listings');

        $this->validateKosOwnership($kosId, $ownerId);

        $query = DB::table('kos_rooms')
            ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
            ->select('kos_rooms.*', 'kos_listings.title as kos_title')
            ->where('kos_rooms.kos_id', $kosId);

        if ($status && in_array($status, ['available', 'occupied', 'maintenance'], true)) {
            $query->where('kos_rooms.status', $status);
        }

        return $query->orderBy('kos_rooms.room_number', 'asc')
            ->get()
            ->map(fn (object $row): array => $this->formatRoom($row))
            ->all();
    }

    /**
     * Get details of a single room
     *
     * @return array<string, mixed>
     */
    public function room(User $user, string $roomId): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTable('kos_rooms');
        $this->ensureTable('kos_listings');

        $row = DB::table('kos_rooms')
            ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
            ->select('kos_rooms.*', 'kos_listings.title as kos_title', 'kos_listings.owner_id')
            ->where('kos_rooms.id', $roomId)
            ->first();

        if (! $row) {
            throw new RuntimeException('Kamar tidak ditemukan', 404);
        }

        if ((string) $row->owner_id !== $ownerId) {
            throw new RuntimeException('Forbidden', 403);
        }

        return $this->formatRoom($row);
    }

    /**
     * Create a room
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createRoom(User $user, array $data): array
    {
        $data = $this->normalizeRoomInput($data);
        $this->ownerContext->requireVerifiedOwner($user);
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTable('kos_rooms');
        $this->ensureTable('kos_listings');

        $kosId = trim((string) ($data['kos_id'] ?? ''));
        $roomNumber = trim((string) ($data['room_number'] ?? ''));
        $roomType = trim((string) ($data['room_type'] ?? ''));
        $price = (int) ($data['price_per_month'] ?? 0);
        $maxOccupant = (int) ($data['max_occupant'] ?? 1);
        $status = trim((string) ($data['status'] ?? 'available'));
        $rentalType = trim((string) ($data['rental_type'] ?? 'monthly'));
        $description = isset($data['description']) ? trim((string) $data['description']) : null;
        $facilityIds = $this->normalizeFacilityIds($data['facility_ids'] ?? []);

        if ($kosId === '' || $roomNumber === '' || $roomType === '' || $price <= 0) {
            throw new RuntimeException('kos_id, room_number, room_type, dan price_per_month wajib diisi', 400);
        }

        if (! in_array($status, ['available', 'occupied', 'maintenance'], true)) {
            throw new RuntimeException('Status tidak valid. Gunakan: available, occupied, maintenance', 400);
        }

        if (! in_array($rentalType, ['daily', 'monthly', 'yearly'], true)) {
            throw new RuntimeException('rental_type tidak valid. Gunakan: daily, monthly, yearly', 400);
        }

        $this->validateKosOwnership($kosId, $ownerId);
        $this->validateFacilityIds($facilityIds);

        $exists = DB::table('kos_rooms')
            ->where('kos_id', $kosId)
            ->where('room_number', $roomNumber)
            ->exists();

        if ($exists) {
            throw new RuntimeException("Nomor kamar '$roomNumber' sudah ada di kos ini", 409);
        }

        $id = (string) Str::uuid();
        $now = now();

        $attributes = [
            'id' => $id,
            'kos_id' => $kosId,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->assignIfColumnExists($attributes, 'room_number', $roomNumber);
        $this->assignIfColumnExists($attributes, 'room_type', $roomType);
        $this->assignIfColumnExists($attributes, 'price_per_month', $price);
        $this->assignIfColumnExists($attributes, 'status', $status);
        $this->assignIfColumnExists($attributes, 'max_occupant', $maxOccupant);
        $this->assignIfColumnExists($attributes, 'rental_type', $rentalType);
        $this->assignIfColumnExists($attributes, 'description', $description);

        DB::table('kos_rooms')->insert($attributes);

        $this->syncRoomFacilities($id, $facilityIds);

        return $this->room($user, $id);
    }

    /**
     * Update an existing room
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateRoom(User $user, string $roomId, array $data): array
    {
        $data = $this->normalizeRoomInput($data);
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTable('kos_rooms');
        $this->ensureTable('kos_listings');

        $row = DB::table('kos_rooms')
            ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
            ->select('kos_rooms.*', 'kos_listings.owner_id')
            ->where('kos_rooms.id', $roomId)
            ->first();

        if (! $row) {
            throw new RuntimeException('Kamar tidak ditemukan', 404);
        }

        if ((string) $row->owner_id !== $ownerId) {
            throw new RuntimeException('Forbidden', 403);
        }

        $attributes = [];

        if (array_key_exists('room_number', $data)) {
            $roomNumber = trim((string) $data['room_number']);
            if ($roomNumber === '') {
                throw new RuntimeException('room_number tidak boleh kosong', 400);
            }
            $exists = DB::table('kos_rooms')
                ->where('kos_id', $row->kos_id)
                ->where('room_number', $roomNumber)
                ->where('id', '!=', $roomId)
                ->exists();
            if ($exists) {
                throw new RuntimeException("Nomor kamar '$roomNumber' sudah ada", 409);
            }
            $this->assignIfColumnExists($attributes, 'room_number', $roomNumber);
        }

        if (array_key_exists('room_type', $data)) {
            $roomType = trim((string) $data['room_type']);
            if ($roomType === '') {
                throw new RuntimeException('room_type tidak boleh kosong', 400);
            }
            $this->assignIfColumnExists($attributes, 'room_type', $roomType);
        }

        if (array_key_exists('price_per_month', $data)) {
            $price = (int) $data['price_per_month'];
            if ($price <= 0) {
                throw new RuntimeException('price_per_month harus lebih dari 0', 400);
            }
            $this->assignIfColumnExists($attributes, 'price_per_month', $price);
        }

        if (array_key_exists('max_occupant', $data)) {
            $maxOccupant = (int) $data['max_occupant'];
            if ($maxOccupant <= 0) {
                throw new RuntimeException('max_occupant harus lebih dari 0', 400);
            }
            $this->assignIfColumnExists($attributes, 'max_occupant', $maxOccupant);
        }

        if (array_key_exists('status', $data)) {
            $status = trim((string) $data['status']);
            if (! in_array($status, ['available', 'occupied', 'maintenance'], true)) {
                throw new RuntimeException('Status tidak valid', 400);
            }
            $this->assignIfColumnExists($attributes, 'status', $status);
        }

        if (array_key_exists('rental_type', $data)) {
            $rentalType = trim((string) $data['rental_type']);
            if (! in_array($rentalType, ['daily', 'monthly', 'yearly'], true)) {
                throw new RuntimeException('rental_type tidak valid', 400);
            }
            $this->assignIfColumnExists($attributes, 'rental_type', $rentalType);
        }

        if (array_key_exists('description', $data)) {
            $description = $data['description'] !== null ? trim((string) $data['description']) : null;
            $this->assignIfColumnExists($attributes, 'description', $description);
        }

        if ($attributes !== []) {
            $attributes['updated_at'] = now();
            DB::table('kos_rooms')
                ->where('id', $roomId)
                ->update($attributes);
        }

        if (array_key_exists('facility_ids', $data)) {
            $facilityIds = $this->normalizeFacilityIds($data['facility_ids']);
            $this->validateFacilityIds($facilityIds);
            $this->syncRoomFacilities($roomId, $facilityIds);
        }

        if ($attributes === [] && ! array_key_exists('facility_ids', $data)) {
            throw new RuntimeException('Tidak ada field yang diupdate', 400);
        }

        return $this->room($user, $roomId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeRoomInput(array $data): array
    {
        $aliases = [
            'kos_id' => 'kosId',
            'room_number' => 'roomNumber',
            'room_type' => 'roomType',
            'price_per_month' => 'pricePerMonth',
            'max_occupant' => 'maxOccupant',
            'rental_type' => 'rentalType',
            'facility_ids' => 'facilityIds',
        ];

        foreach ($aliases as $snake => $camel) {
            if (! array_key_exists($snake, $data) && array_key_exists($camel, $data)) {
                $data[$snake] = $data[$camel];
            }
        }

        return $data;
    }

    /**
     * Delete a room
     *
     * @return array<string, string>
     */
    public function deleteRoom(User $user, string $roomId): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTable('kos_rooms');
        $this->ensureTable('kos_listings');

        $row = DB::table('kos_rooms')
            ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
            ->select('kos_rooms.id', 'kos_listings.owner_id')
            ->where('kos_rooms.id', $roomId)
            ->first();

        if (! $row) {
            throw new RuntimeException('Kamar tidak ditemukan', 404);
        }

        if ((string) $row->owner_id !== $ownerId) {
            throw new RuntimeException('Forbidden', 403);
        }

        DB::table('room_facilities')->where('room_id', $roomId)->delete();
        DB::table('kos_rooms')->where('id', $roomId)->delete();

        return ['id' => $roomId];
    }

    private function validateKosOwnership(string $kosId, string $ownerId): void
    {
        $found = DB::table('kos_listings')
            ->where('id', $kosId)
            ->where('owner_id', $ownerId)
            ->exists();

        if (! $found) {
            throw new RuntimeException('Kos tidak ditemukan atau bukan milik Anda', 403);
        }
    }

    private function validateFacilityIds(array $facilityIds): void
    {
        if (empty($facilityIds)) {
            return;
        }

        $this->ensureTable('facilities');

        $count = DB::table('facilities')
            ->whereIn('id', $facilityIds)
            ->count();

        if ($count !== count($facilityIds)) {
            throw new RuntimeException('Ada facility_ids yang tidak valid', 400);
        }
    }

    private function syncRoomFacilities(string $roomId, array $facilityIds): void
    {
        $this->ensureTable('room_facilities');

        DB::table('room_facilities')->where('room_id', $roomId)->delete();

        if (empty($facilityIds)) {
            return;
        }

        $insertData = [];
        foreach ($facilityIds as $facilityId) {
            $insertData[] = [
                'room_id' => $roomId,
                'facility_id' => (int) $facilityId,
                'created_at' => now(),
            ];
        }

        DB::table('room_facilities')->insert($insertData);
    }

    private function getRoomFacilities(string $roomId): array
    {
        if (! Schema::hasTable('room_facilities') || ! Schema::hasTable('facilities')) {
            return [];
        }

        return DB::table('room_facilities')
            ->join('facilities', 'facilities.id', '=', 'room_facilities.facility_id')
            ->where('room_facilities.room_id', $roomId)
            ->select('facilities.id', 'facilities.name')
            ->orderBy('facilities.name', 'asc')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRoom(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'kosId' => (string) $row->kos_id,
            'kosTitle' => (string) ($row->kos_title ?? ''),
            'roomNumber' => (string) $row->room_number,
            'roomType' => (string) $row->room_type,
            'pricePerMonth' => (int) $row->price_per_month,
            'status' => (string) $row->status,
            'maxOccupant' => (int) $row->max_occupant,
            'rental_type' => (string) ($row->rental_type ?? 'monthly'),
            'facilities' => $this->getRoomFacilities($row->id),
            'description' => $row->description ? (string) $row->description : null,
            'createdAt' => isset($row->created_at) ? (string) $row->created_at : null,
            'updatedAt' => isset($row->updated_at) ? (string) $row->updated_at : null,
        ];
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return array<int, int>
     */
    private function normalizeFacilityIds(array $raw): array
    {
        $ids = [];
        foreach ($raw as $val) {
            $n = (int) $val;
            if ($n > 0) {
                $ids[] = $n;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assignIfColumnExists(array &$attributes, string $column, mixed $value): void
    {
        if (Schema::hasColumn('kos_rooms', $column)) {
            $attributes[$column] = $value;
        }
    }

    private function ensureTable(string $table): void
    {
        if (! Schema::hasTable($table)) {
            throw new RuntimeException("Tabel $table belum tersedia", 500);
        }
    }

    /**
     * Get tenant history for a room
     *
     * @return array<int, array<string, mixed>>
     */
    public function tenantHistory(User $user, string $roomId): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTable('room_registrations');
        $this->ensureTable('kos_rooms');
        $this->ensureTable('kos_listings');

        // Check ownership of room
        $room = DB::table('kos_rooms')
            ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
            ->where('kos_rooms.id', $roomId)
            ->where('kos_listings.owner_id', $ownerId)
            ->select('kos_rooms.id')
            ->first();

        if (! $room) {
            throw new RuntimeException('Kamar tidak ditemukan atau bukan milik Anda', 403);
        }

        $displayNameSelect = Schema::hasColumn('users', 'display_name')
            ? 'u.display_name'
            : DB::raw("'User' as display_name");

        $rows = DB::table('room_registrations as rr')
            ->join('users as u', 'u.id', '=', 'rr.user_id')
            ->where('rr.room_id', $roomId)
            ->select([
                'rr.id as registration_id',
                'rr.status',
                'rr.start_date',
                'rr.end_date',
                'rr.registered_at',
                'rr.reject_reason',
                $displayNameSelect,
                'u.email',
                'u.phone',
            ])
            ->orderBy('rr.registered_at', 'desc')
            ->get();

        $history = [];
        foreach ($rows as $row) {
            $stats = DB::table('payment_history')
                ->where('registration_id', $row->registration_id)
                ->where('payment_status', 'paid')
                ->selectRaw('COUNT(*) as count, SUM(amount) as total')
                ->first();

            $history[] = [
                'name' => (string) ($row->display_name ?? 'User'),
                'email' => (string) ($row->email ?? ''),
                'phone' => (string) ($row->phone ?? ''),
                'status' => (string) ($row->status ?? ''),
                'paymentCount' => (int) ($stats->count ?? 0),
                'totalPaid' => (int) ($stats->total ?? 0),
                'startDate' => $row->start_date ? (string) $row->start_date : null,
                'endDate' => $row->end_date ? (string) $row->end_date : null,
                'registeredAt' => $row->registered_at ? (string) $row->registered_at : null,
                'rejectReason' => $row->reject_reason ? (string) $row->reject_reason : null,
            ];
        }

        return $history;
    }

    /**
     * Get payment history for a room
     *
     * @return array<int, array<string, mixed>>
     */
    public function paymentHistory(User $user, string $roomId): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTable('payment_history');
        $this->ensureTable('room_registrations');
        $this->ensureTable('kos_rooms');
        $this->ensureTable('kos_listings');

        // Check ownership of room
        $room = DB::table('kos_rooms')
            ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
            ->where('kos_rooms.id', $roomId)
            ->where('kos_listings.owner_id', $ownerId)
            ->select('kos_rooms.id')
            ->first();

        if (! $room) {
            throw new RuntimeException('Kamar tidak ditemukan atau bukan milik Anda', 403);
        }

        $displayNameSelect = Schema::hasColumn('users', 'display_name')
            ? 'u.display_name'
            : DB::raw("'User' as display_name");

        $rows = DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->join('users as u', 'u.id', '=', 'rr.user_id')
            ->where('rr.room_id', $roomId)
            ->select([
                'ph.id',
                'ph.amount',
                'ph.period_month',
                'ph.payment_status',
                'ph.payment_method',
                'ph.paid_at',
                'ph.created_at',
                $displayNameSelect,
                'u.email',
            ])
            ->orderByRaw('COALESCE(ph.paid_at, ph.created_at) DESC')
            ->get();

        $history = [];
        foreach ($rows as $row) {
            $history[] = [
                'id' => (int) $row->id,
                'tenantName' => (string) ($row->display_name ?? 'User'),
                'tenantEmail' => (string) ($row->email ?? ''),
                'amount' => (int) ($row->amount ?? 0),
                'periodMonth' => (string) ($row->period_month ?? ''),
                'paymentStatus' => (string) ($row->payment_status ?? 'unpaid'),
                'paymentMethod' => (string) ($row->payment_method ?? ''),
                'paidAt' => $row->paid_at ? \Carbon\Carbon::parse((string) $row->paid_at)->toDateString() : null,
                'createdAt' => $row->created_at ? (string) $row->created_at : null,
            ];
        }

        return $history;
    }
}

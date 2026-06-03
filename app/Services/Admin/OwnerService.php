<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class OwnerService
{
    public function paginateOwners(): LengthAwarePaginator
    {
        return DB::table('users')
            ->select([
                'users.id',
                'users.display_name',
                'users.email',
                'users.phone',
                'users.created_at',
            ])
            ->selectSub(function ($query) {
                $query->from('kos_listings')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('kos_listings.owner_id', 'users.id');
            }, 'total_properties')
            ->selectSub(function ($query) {
                $query->from('kos_rooms')
                    ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('kos_listings.owner_id', 'users.id');
            }, 'total_rooms')
            ->selectSub(function ($query) {
                $query->from('room_registrations')
                    ->join('kos_listings', 'kos_listings.id', '=', 'room_registrations.kos_id')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('kos_listings.owner_id', 'users.id')
                    ->whereIn('room_registrations.status', ['approved', 'active']);
            }, 'active_tenants')
            ->where('users.role', 'owner')
            ->latest('users.created_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function getOwner(string $id): stdClass
    {
        return DB::table('users')
            ->select([
                'id',
                'display_name',
                'email',
                'phone',
                'address',
                'created_at',
            ])
            ->where('role', 'owner')
            ->where('id', $id)
            ->firstOrFail();
    }

    public function getOwnerStats(string $id): array
    {
        return [
            'totalProperties' => DB::table('kos_listings')
                ->where('owner_id', $id)
                ->count(),

            'totalRooms' => DB::table('kos_rooms')
                ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
                ->where('kos_listings.owner_id', $id)
                ->count(),

            'occupiedRooms' => DB::table('kos_rooms')
                ->join('kos_listings', 'kos_listings.id', '=', 'kos_rooms.kos_id')
                ->where('kos_listings.owner_id', $id)
                ->where('kos_rooms.status', 'occupied')
                ->count(),

            'activeTenants' => DB::table('room_registrations')
                ->join('kos_listings', 'kos_listings.id', '=', 'room_registrations.kos_id')
                ->where('kos_listings.owner_id', $id)
                ->whereIn('room_registrations.status', ['approved', 'active'])
                ->count(),
        ];
    }

    public function getOwnerProperties(string $id): Collection
    {
        return DB::table('kos_listings')
            ->select([
                'kos_listings.id',
                'kos_listings.title',
                'kos_listings.price_per_month',
            ])
            ->selectRaw('kos_listings.location as address')
            ->selectSub(function ($query) {
                $query->from('kos_rooms')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('kos_rooms.kos_id', 'kos_listings.id');
            }, 'total_rooms')
            ->selectSub(function ($query) {
                $query->from('kos_rooms')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('kos_rooms.kos_id', 'kos_listings.id')
                    ->where('kos_rooms.status', 'occupied');
            }, 'occupied_rooms')
            ->where('kos_listings.owner_id', $id)
            ->latest('kos_listings.created_at')
            ->get();
    }

    public function paginateOwnerVerifications(?string $status): LengthAwarePaginator
    {
        $query = DB::table('users')
            ->select([
                'id',
                'display_name',
                'email',
                'phone',
                'ktp_photo',
                'owner_verification_status',
                'owner_verification_submitted_at',
                'owner_verification_rejection_reason',
            ])
            ->where('role', 'owner');

        if ($status && in_array($status, ['draft', 'pending', 'approved', 'rejected'], true)) {
            $query->where('owner_verification_status', $status);
        }

        return $query
            ->orderByRaw("CASE owner_verification_status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 WHEN 'draft' THEN 2 WHEN 'approved' THEN 3 ELSE 4 END")
            ->latest('owner_verification_submitted_at')
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function getOwnerVerification(string $id): stdClass
    {
        return DB::table('users')
            ->select([
                'users.id',
                'users.display_name',
                'users.email',
                'users.phone',
                'users.address',
                'users.photo_url',
                'users.ktp_photo',
                'users.owner_verification_status',
                'users.owner_verification_submitted_at',
                'users.owner_verification_verified_at',
                'users.owner_verification_rejection_reason',
                'users.created_at',
                'verifier.display_name as verified_by_name',
            ])
            ->leftJoin('users as verifier', 'verifier.id', '=', 'users.owner_verification_verified_by')
            ->where('users.role', 'owner')
            ->where('users.id', $id)
            ->firstOrFail();
    }

    public function approveOwnerVerification(string $id, ?string $adminId): void
    {
        DB::table('users')
            ->where('role', 'owner')
            ->where('id', $id)
            ->update([
                'owner_verification_status' => 'approved',
                'owner_verification_verified_at' => now(),
                'owner_verification_verified_by' => $adminId,
                'owner_verification_rejection_reason' => null,
                'updated_at' => now(),
            ]);
    }

    public function rejectOwnerVerification(string $id, string $reason, ?string $adminId): void
    {
        DB::table('users')
            ->where('role', 'owner')
            ->where('id', $id)
            ->update([
                'owner_verification_status' => 'rejected',
                'owner_verification_verified_at' => now(),
                'owner_verification_verified_by' => $adminId,
                'owner_verification_rejection_reason' => trim($reason),
                'updated_at' => now(),
            ]);
    }

    public function paginateFacilities(): LengthAwarePaginator
    {
        return DB::table('facilities')
            ->select([
                'facilities.id',
                'facilities.name',
                'facilities.created_at',
                'users.display_name as created_by_name',
            ])
            ->leftJoin('users', 'users.id', '=', 'facilities.created_by')
            ->selectSub(function ($query) {
                $query->from('room_facilities')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('room_facilities.facility_id', 'facilities.id');
            }, 'room_usage_count')
            ->selectSub(function ($query) {
                $query->from('kos_facilities')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('kos_facilities.facility_id', 'facilities.id');
            }, 'kos_usage_count')
            ->orderBy('facilities.name')
            ->paginate(10)
            ->withQueryString();
    }

    public function getFacility(int $id): stdClass
    {
        return DB::table('facilities')
            ->where('id', $id)
            ->firstOrFail();
    }

    public function createFacility(string $name, ?string $adminId): void
    {
        DB::table('facilities')->insert([
            'name' => trim($name),
            'created_by' => $adminId,
            'created_at' => now(),
        ]);
    }

    public function updateFacility(int $id, string $name): void
    {
        DB::table('facilities')
            ->where('id', $id)
            ->update([
                'name' => trim($name),
            ]);
    }

    public function deleteFacility(int $id): bool
    {
        $usedByRooms = DB::table('room_facilities')
            ->where('facility_id', $id)
            ->exists();

        $usedByKos = DB::table('kos_facilities')
            ->where('facility_id', $id)
            ->exists();

        if ($usedByRooms || $usedByKos) {
            return false;
        }

        return DB::table('facilities')
            ->where('id', $id)
            ->delete() > 0;
    }
}

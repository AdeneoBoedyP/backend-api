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
}

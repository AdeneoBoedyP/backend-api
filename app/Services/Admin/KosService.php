<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class KosService
{
    public function paginateKos(): LengthAwarePaginator
    {
        $search = request('search');

        return DB::table('kos_listings')
            ->join('users', 'users.id', '=', 'kos_listings.owner_id')
            ->select([
                'kos_listings.id',
                'kos_listings.title',
                'kos_listings.location',
                'kos_listings.price_per_month',
                'kos_listings.rating',
                'kos_listings.created_at',
                'users.display_name as owner_name',
            ])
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
            ->selectSub(function ($query) {
                $query->from('room_registrations')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('room_registrations.kos_id', 'kos_listings.id')
                    ->whereIn('room_registrations.status', ['approved', 'active']);
            }, 'active_tenants')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('kos_listings.title', 'like', "%{$search}%")
                        ->orWhere('kos_listings.location', 'like', "%{$search}%");
                });
            })
            ->latest('kos_listings.created_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function getKos(string $id): stdClass
    {
        return DB::table('kos_listings')
            ->join('users', 'users.id', '=', 'kos_listings.owner_id')
            ->select([
                'kos_listings.id',
                'kos_listings.title',
                'kos_listings.location',
                'kos_listings.description',
                'kos_listings.price_per_month',
                'kos_listings.rating',
                'kos_listings.owner_contact',
                'kos_listings.created_at',
                'users.display_name as owner_name',
            ])
            ->where('kos_listings.id', $id)
            ->firstOrFail();
    }

    public function getKosStats(string $id): array
    {
        return [
            'totalRooms' => DB::table('kos_rooms')
                ->where('kos_id', $id)
                ->count(),

            'availableRooms' => DB::table('kos_rooms')
                ->where('kos_id', $id)
                ->where('status', 'available')
                ->count(),

            'occupiedRooms' => DB::table('kos_rooms')
                ->where('kos_id', $id)
                ->where('status', 'occupied')
                ->count(),

            'maintenanceRooms' => DB::table('kos_rooms')
                ->where('kos_id', $id)
                ->where('status', 'maintenance')
                ->count(),

            'activeTenants' => DB::table('room_registrations')
                ->where('kos_id', $id)
                ->whereIn('status', ['approved', 'active'])
                ->count(),
        ];
    }

    public function getKosRooms(string $id): Collection
    {
        return DB::table('kos_rooms')
            ->select([
                'room_number',
                'room_type',
                'price_per_month',
                'rental_type',
                'status',
                'max_occupant',
            ])
            ->where('kos_id', $id)
            ->orderBy('room_number')
            ->get();
    }

    public function getRecentRegistrations(string $id): Collection
    {
        return DB::table('room_registrations')
            ->join('users', 'users.id', '=', 'room_registrations.user_id')
            ->join('kos_rooms', 'kos_rooms.id', '=', 'room_registrations.room_id')
            ->select([
                'users.display_name as user_name',
                'kos_rooms.room_number',
                'room_registrations.status',
                'room_registrations.start_date',
                'room_registrations.end_date',
                'room_registrations.registered_at',
            ])
            ->where('room_registrations.kos_id', $id)
            ->latest('room_registrations.registered_at')
            ->limit(20)
            ->get();
    }
}

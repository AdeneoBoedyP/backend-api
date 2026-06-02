<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PublicLaundryPlaceService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function places(): array
    {
        if (! Schema::hasTable('laundry_places')) {
            throw new RuntimeException('Tabel laundry_places belum tersedia', 500);
        }

        $select = [];
        foreach (['id', 'name', 'address', 'rating', 'distance_km', 'image_url', 'open_hours'] as $column) {
            $select[] = Schema::hasColumn('laundry_places', $column)
                ? $column
                : DB::raw("'' as ".$column);
        }

        $query = DB::table('laundry_places')->select($select);

        if (Schema::hasColumn('laundry_places', 'distance_km')) {
            $query->orderBy('distance_km');
        }

        return $query->get()
            ->map(fn (object $row): array => [
                'id' => (string) ($row->id ?? ''),
                'name' => (string) ($row->name ?? ''),
                'address' => (string) ($row->address ?? ''),
                'rating' => (float) ($row->rating ?? 0),
                'distanceKm' => (float) ($row->distance_km ?? 0),
                'imageUrl' => (string) ($row->image_url ?? ''),
                'openHours' => (string) ($row->open_hours ?? ''),
            ])
            ->all();
    }
}

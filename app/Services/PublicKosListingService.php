<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PublicKosListingService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function listings(array $filters = []): array
    {
        $this->ensureListingsTable();

        $query = DB::table('kos_listings');
        $this->applyFilters($query, $filters);

        if (Schema::hasColumn('kos_listings', 'created_at')) {
            $query->orderByDesc('created_at');
        } else {
            $query->orderBy('id');
        }

        $rows = $query->get();
        $ids = $rows->map(fn (object $row): string => (string) ($row->id ?? ''))
            ->filter()
            ->values()
            ->all();

        $imagesByKos = $this->imagesByKos($ids);
        $facilitiesByKos = $this->facilitiesByKos($ids);

        return $rows
            ->map(fn (object $row): array => $this->listingPayload(
                $row,
                $imagesByKos[(string) ($row->id ?? '')] ?? [],
                $facilitiesByKos[(string) ($row->id ?? '')] ?? [],
            ))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function listing(string $id): array
    {
        $this->ensureListingsTable();

        $row = DB::table('kos_listings')
            ->where('id', $id)
            ->first();

        if (! $row) {
            throw new RuntimeException('Kos tidak ditemukan', 404);
        }

        $imagesByKos = $this->imagesByKos([$id]);
        $facilitiesByKos = $this->facilitiesByKos([$id]);

        return $this->listingPayload(
            $row,
            $imagesByKos[$id] ?? [],
            $facilitiesByKos[$id] ?? [],
        );
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters($query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $searchColumns = array_values(array_filter(
                ['title', 'location', 'description'],
                fn (string $column): bool => Schema::hasColumn('kos_listings', $column),
            ));

            if ($searchColumns !== []) {
                $query->where(function ($nested) use ($searchColumns, $search): void {
                    foreach ($searchColumns as $column) {
                        $nested->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            }
        }

        $maxPrice = $filters['max_price'] ?? null;
        if ($maxPrice !== null && $maxPrice !== '' && Schema::hasColumn('kos_listings', 'price_per_month')) {
            $query->where('price_per_month', '<=', (int) $maxPrice);
        }

        $facilities = $this->normalizeFacilityFilter($filters['facilities'] ?? null);
        if ($facilities !== []) {
            if (! $this->hasFacilitySchema()) {
                $query->whereRaw('1 = 0');

                return;
            }

            foreach ($facilities as $facility) {
                $query->whereExists(function ($subQuery) use ($facility): void {
                    $subQuery
                        ->select(DB::raw('1'))
                        ->from('kos_facilities as kf')
                        ->join('facilities as f', 'f.id', '=', 'kf.facility_id')
                        ->whereColumn('kf.kos_id', 'kos_listings.id')
                        ->whereRaw('LOWER(f.name) = ?', [mb_strtolower($facility)]);
                });
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function normalizeFacilityFilter(mixed $value): array
    {
        if (is_array($value)) {
            $items = $value;
        } else {
            $items = explode(',', (string) ($value ?? ''));
        }

        return collect($items)
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '')
            ->unique(fn (string $item): string => mb_strtolower($item))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $kosIds
     * @return array<string, array<int, string>>
     */
    private function imagesByKos(array $kosIds): array
    {
        if ($kosIds === [] || ! $this->hasImageSchema()) {
            return [];
        }

        $query = DB::table('kos_images')
            ->whereIn('kos_id', $kosIds)
            ->select('kos_id', 'image_url');

        if (Schema::hasColumn('kos_images', 'display_order')) {
            $query->orderBy('display_order');
        }
        if (Schema::hasColumn('kos_images', 'id')) {
            $query->orderBy('id');
        }

        return $query->get()
            ->groupBy(fn (object $row): string => (string) $row->kos_id)
            ->map(fn (Collection $rows): array => $rows
                ->map(fn (object $row): string => (string) ($row->image_url ?? ''))
                ->filter()
                ->values()
                ->all())
            ->all();
    }

    /**
     * @param  array<int, string>  $kosIds
     * @return array<string, array<int, string>>
     */
    private function facilitiesByKos(array $kosIds): array
    {
        if ($kosIds === [] || ! $this->hasFacilitySchema()) {
            return [];
        }

        return DB::table('kos_facilities as kf')
            ->join('facilities as f', 'f.id', '=', 'kf.facility_id')
            ->whereIn('kf.kos_id', $kosIds)
            ->select('kf.kos_id', 'f.name')
            ->orderBy('f.name')
            ->get()
            ->groupBy(fn (object $row): string => (string) $row->kos_id)
            ->map(fn (Collection $rows): array => $rows
                ->map(fn (object $row): string => (string) ($row->name ?? ''))
                ->filter()
                ->values()
                ->all())
            ->all();
    }

    /**
     * @param  array<int, string>  $imageUrls
     * @param  array<int, string>  $facilities
     * @return array<string, mixed>
     */
    private function listingPayload(object $row, array $imageUrls, array $facilities): array
    {
        $id = (string) ($row->id ?? '');
        $accessCode = Schema::hasColumn('kos_listings', 'access_code')
            ? (string) ($row->access_code ?? '')
            : '';

        if ($accessCode === '' && $id !== '') {
            $accessCode = $this->generateAccessCode($id);
        }

        return [
            'id' => $id,
            'ownerId' => Schema::hasColumn('kos_listings', 'owner_id') ? (string) ($row->owner_id ?? '') : '',
            'title' => Schema::hasColumn('kos_listings', 'title') ? (string) ($row->title ?? '') : '',
            'location' => Schema::hasColumn('kos_listings', 'location') ? (string) ($row->location ?? '') : '',
            'description' => Schema::hasColumn('kos_listings', 'description') ? (string) ($row->description ?? '') : '',
            'pricePerMonth' => Schema::hasColumn('kos_listings', 'price_per_month') ? (int) ($row->price_per_month ?? 0) : 0,
            'rating' => Schema::hasColumn('kos_listings', 'rating') ? (float) ($row->rating ?? 0) : 0,
            'accessCode' => $accessCode,
            'ownerContact' => Schema::hasColumn('kos_listings', 'owner_contact') ? (string) ($row->owner_contact ?? '') : '',
            'imageUrls' => $imageUrls,
            'facilities' => $facilities,
            'createdAt' => Schema::hasColumn('kos_listings', 'created_at') && isset($row->created_at) ? (string) $row->created_at : null,
            'updatedAt' => Schema::hasColumn('kos_listings', 'updated_at') && isset($row->updated_at) ? (string) $row->updated_at : null,
        ];
    }

    private function generateAccessCode(string $id): string
    {
        $token = strtoupper(substr(str_replace('-', '', $id), 0, 6));

        return 'KOS-'.$token;
    }

    private function hasImageSchema(): bool
    {
        return Schema::hasTable('kos_images')
            && Schema::hasColumn('kos_images', 'kos_id')
            && Schema::hasColumn('kos_images', 'image_url');
    }

    private function hasFacilitySchema(): bool
    {
        return Schema::hasTable('kos_facilities')
            && Schema::hasTable('facilities')
            && Schema::hasColumn('kos_facilities', 'kos_id')
            && Schema::hasColumn('kos_facilities', 'facility_id')
            && Schema::hasColumn('facilities', 'id')
            && Schema::hasColumn('facilities', 'name');
    }

    private function ensureListingsTable(): void
    {
        if (! Schema::hasTable('kos_listings')) {
            throw new RuntimeException('Tabel kos_listings belum tersedia', 500);
        }
    }
}

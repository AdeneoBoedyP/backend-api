<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MerchantService
{
    /**
     * @return array<int, array<string, mixed>>|array<string, mixed>
     */
    public function merchants(string $type, ?string $id = null, ?float $latitude = null, ?float $longitude = null): array
    {
        $this->ensureMerchantTables();

        $type = $this->normalizeType($type);
        $placeTable = $type === 'catering' ? 'catering_places' : 'laundry_places';
        $query = DB::table('merchants as m')
            ->where('m.merchant_type', $type);

        $placeJoinAlias = null;
        if ($this->canJoinPlaceTable($placeTable)) {
            $placeJoinAlias = 'p';
            $query->leftJoin("{$placeTable} as {$placeJoinAlias}", "{$placeJoinAlias}.merchant_id", '=', 'm.id');
        }

        if ($id !== null && trim($id) !== '') {
            $query->where(function ($query) use ($id, $placeJoinAlias): void {
                $query->where('m.id', $id);
                if ($placeJoinAlias !== null) {
                    $query->orWhere("{$placeJoinAlias}.id", $id);
                }
            });
        }

        $rows = $query
            ->select($this->merchantSelect($placeTable, $placeJoinAlias))
            ->orderBy('m.business_name')
            ->get();

        $payload = $rows
            ->map(fn (object $row): array => $this->merchantPayload($row, $type, $latitude, $longitude))
            ->values();

        if ($id !== null && trim($id) !== '') {
            $merchant = $payload->first();
            if (! $merchant) {
                throw new RuntimeException('Merchant tidak ditemukan', 404);
            }

            return $merchant;
        }

        return $payload->all();
    }

    private function ensureMerchantTables(): void
    {
        foreach (['merchants', 'products'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia", 500);
            }
        }
    }

    private function normalizeType(string $type): string
    {
        $type = strtolower(trim($type));

        return in_array($type, ['laundry', 'catering'], true) ? $type : 'laundry';
    }

    private function canJoinPlaceTable(string $table): bool
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, 'merchant_id');
    }

    /**
     * @return array<int, string>
     */
    private function merchantSelect(string $placeTable, ?string $placeAlias): array
    {
        $select = [
            'm.id',
            'm.business_name',
            'm.merchant_type',
        ];

        foreach (['phone', 'email', 'address', 'description', 'status', 'image_url', 'latitude', 'longitude'] as $column) {
            if (Schema::hasColumn('merchants', $column)) {
                $select[] = "m.{$column}";
            }
        }

        if ($placeAlias === null) {
            return $select;
        }

        foreach (['id', 'name', 'address', 'rating', 'distance_km', 'image_url', 'open_hours', 'latitude', 'longitude'] as $column) {
            if (Schema::hasColumn($placeTable, $column)) {
                $select[] = "{$placeAlias}.{$column} as place_{$column}";
            }
        }

        return $select;
    }

    /**
     * @return array<string, mixed>
     */
    private function merchantPayload(object $merchant, string $type, ?float $latitude, ?float $longitude): array
    {
        $products = $this->products((string) $merchant->id, $type);
        $reviews = $this->reviews((string) $merchant->id);
        $rating = $this->rating($merchant, $reviews);
        $distance = $this->distance($merchant, $latitude, $longitude);
        $openState = $this->openState((string) $merchant->id, $merchant->open_hours ?? $merchant->place_open_hours ?? null);

        return [
            'id' => (string) $merchant->id,
            'place_id' => (string) ($merchant->place_id ?? ''),
            'merchant_id' => (string) $merchant->id,
            'type' => $type,
            'name' => $merchant->business_name ?? $merchant->place_name ?? 'Merchant',
            'subtitle' => $this->subtitle($type, $products),
            'address' => $merchant->address ?? $merchant->place_address ?? '',
            'rating' => $rating,
            'review_count' => count($reviews),
            'distance_km' => $distance['value'],
            'image_url' => $merchant->image_url ?? $merchant->place_image_url ?? ($products->first()['image_url'] ?? ''),
            'status' => $openState['is_open_now'] ? ($merchant->status ?? 'Tersedia') : 'Tutup',
            'tags' => $this->tags($type, $products),
            'min_price' => $products->min('price') ?? 0,
            'price_unit' => $type === 'laundry' ? ($products->firstWhere('unit', '!=', '')['unit'] ?? '/kg') : '',
            'eta' => $distance['eta'],
            'open_hours' => $openState['open_hours'],
            'open_time' => $openState['open_time'],
            'close_time' => $openState['close_time'],
            'is_open_now' => $openState['is_open_now'],
            'description' => $merchant->description ?? $this->description($type),
            'phone' => $merchant->phone ?? '',
            'email' => $merchant->email ?? '',
            'menu_items' => $products->values()->all(),
            'reviews' => $reviews,
            'has_distance_estimate' => $distance['estimated'],
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function products(string $merchantId, string $type): Collection
    {
        $query = DB::table('products')
            ->where('products.merchant_id', $merchantId);

        if (Schema::hasTable('catering_package_categories') && Schema::hasColumn('products', 'catering_package_category_id')) {
            $query->leftJoin('catering_package_categories as cpc', 'cpc.id', '=', 'products.catering_package_category_id');
        }

        if (Schema::hasColumn('products', 'service_type')) {
            $query->where(function ($query) use ($type): void {
                $query->where('products.service_type', $type)->orWhereNull('products.service_type');
            });
        }

        if (Schema::hasColumn('products', 'is_active')) {
            $query->where('products.is_active', 1);
        }

        return $query
            ->select($this->productSelect())
            ->orderBy('products.nama_produk')
            ->get()
            ->map(fn (object $product): array => [
                'id' => (string) $product->id,
                'name' => $product->nama_produk ?? '',
                'description' => $product->deskripsi ?? '',
                'price' => (float) ($product->harga ?? 0),
                'image_url' => $product->image_url ?? '',
                'category' => $product->category_name ?? $product->category ?? '',
                'unit' => $type === 'laundry' ? ($product->satuan ?? $product->unit ?? '/kg') : '',
                'price_20_days' => isset($product->price_20_days) ? (float) $product->price_20_days : null,
                'price_30_days' => (float) ($product->harga ?? 0),
                'package_delivery_type' => $product->package_delivery_type ?? null,
            ]);
    }

    /**
     * @return array<int, string>
     */
    private function productSelect(): array
    {
        $select = ['products.id', 'products.nama_produk', 'products.deskripsi', 'products.harga'];

        foreach (['image_url', 'category', 'satuan', 'unit', 'price_20_days', 'package_delivery_type'] as $column) {
            if (Schema::hasColumn('products', $column)) {
                $select[] = "products.{$column}";
            }
        }

        if (Schema::hasTable('catering_package_categories') && Schema::hasColumn('products', 'catering_package_category_id')) {
            $select[] = 'cpc.category_name';
        }

        return $select;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function reviews(string $merchantId): array
    {
        if (! Schema::hasTable('merchant_reviews')) {
            return [];
        }

        $query = DB::table('merchant_reviews as mr')
            ->leftJoin('users as u', 'u.id', '=', 'mr.user_id')
            ->leftJoin('products as p', 'p.id', '=', 'mr.product_id')
            ->where('mr.merchant_id', $merchantId)
            ->whereNull('mr.deleted_at')
            ->orderByDesc('mr.created_at')
            ->limit(10);

        return $query
            ->select([
                'mr.id',
                'mr.product_id',
                'mr.user_id',
                'mr.rating',
                'mr.comment',
                'mr.created_at',
                'mr.updated_at',
                'u.display_name',
                'p.nama_produk',
            ])
            ->get()
            ->map(fn (object $review): array => [
                'id' => (string) $review->id,
                'product_id' => (string) ($review->product_id ?? ''),
                'product_name' => $review->nama_produk ?? '',
                'user_id' => (string) $review->user_id,
                'reviewer' => $review->display_name ?? 'User',
                'rating' => (float) $review->rating,
                'comment' => $review->comment ?? '',
                'time_label' => $review->created_at ? \Carbon\Carbon::parse($review->created_at)->diffForHumans() : '',
                'created_at' => $review->created_at,
                'updated_at' => $review->updated_at,
                'deleted_at' => '',
                'is_deleted' => false,
                'edit_count' => 0,
                'remaining_edit_attempts' => 3,
            ])
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $reviews
     */
    private function rating(object $merchant, array $reviews): float
    {
        if ($reviews !== []) {
            return round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
        }

        return (float) ($merchant->place_rating ?? $merchant->rating ?? 0);
    }

    /**
     * @return array{value: float, eta: string, estimated: bool}
     */
    private function distance(object $merchant, ?float $latitude, ?float $longitude): array
    {
        $merchantLat = $merchant->latitude ?? $merchant->place_latitude ?? null;
        $merchantLng = $merchant->longitude ?? $merchant->place_longitude ?? null;

        if ($latitude !== null && $longitude !== null && $merchantLat !== null && $merchantLng !== null) {
            $distance = $this->haversine($latitude, $longitude, (float) $merchantLat, (float) $merchantLng);

            return [
                'value' => round($distance, 1),
                'eta' => $this->eta($distance),
                'estimated' => true,
            ];
        }

        $distance = (float) ($merchant->place_distance_km ?? $merchant->distance_km ?? 0);

        return [
            'value' => $distance,
            'eta' => $distance > 0 ? $this->eta($distance) : '',
            'estimated' => $distance > 0,
        ];
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);
        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function eta(float $distanceKm): string
    {
        $minutes = max(10, (int) ceil(($distanceKm / 20) * 60));
        $rounded = (int) ceil($minutes / 5) * 5;

        return "{$rounded}-" . ($rounded + 10) . ' mnt';
    }

    /**
     * @return array{open_hours: string, open_time: string, close_time: string, is_open_now: bool}
     */
    private function openState(string $merchantId, ?string $fallbackOpenHours): array
    {
        $openHours = (string) ($fallbackOpenHours ?? '');
        $openTime = '';
        $closeTime = '';
        $isOpenNow = true;

        if (Schema::hasTable('merchant_operating_hours')) {
            $today = (int) now()->dayOfWeek;
            $row = DB::table('merchant_operating_hours')
                ->where('merchant_id', $merchantId)
                ->where('day_of_week', $today)
                ->first();

            if ($row) {
                $openTime = substr((string) ($row->opening_time ?? ''), 0, 5);
                $closeTime = substr((string) ($row->closing_time ?? ''), 0, 5);
                $openHours = $openTime !== '' && $closeTime !== '' ? "{$openTime} - {$closeTime}" : $openHours;
                $isOpenNow = (bool) ($row->is_open ?? true);

                if ($isOpenNow && $openTime !== '' && $closeTime !== '') {
                    $now = now()->format('H:i');
                    $isOpenNow = $now >= $openTime && $now <= $closeTime;
                }
            }
        }

        if ($openTime === '' && preg_match('/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/', $openHours, $matches)) {
            $openTime = $matches[1];
            $closeTime = $matches[2];
        }

        return [
            'open_hours' => $openHours,
            'open_time' => $openTime,
            'close_time' => $closeTime,
            'is_open_now' => $isOpenNow,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $products
     */
    private function subtitle(string $type, Collection $products): string
    {
        if ($products->isNotEmpty()) {
            return $type === 'laundry' ? 'Layanan laundry siap pesan' : 'Menu catering siap pesan';
        }

        return $type === 'laundry' ? 'Laundry dan antar jemput' : 'Paket catering harian';
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $products
     * @return array<int, string>
     */
    private function tags(string $type, Collection $products): array
    {
        $tags = $products
            ->pluck('category')
            ->filter()
            ->unique()
            ->take(3)
            ->map(fn (string $tag): string => strtoupper($tag))
            ->values()
            ->all();

        if ($tags !== []) {
            return $tags;
        }

        return $type === 'laundry' ? ['LAUNDRY', 'ANTAR JEMPUT'] : ['CATERING', 'HARIAN'];
    }

    private function description(string $type): string
    {
        return $type === 'laundry'
            ? 'Layanan laundry dari merchant Sentra Ruang.'
            : 'Menu catering dari merchant Sentra Ruang.';
    }
}

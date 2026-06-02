<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MerchantProfileService
{
    public function __construct(
        private readonly MerchantContextService $merchantContext,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function profile(User $user): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);

        return $this->profilePayload($merchant, $user);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateProfile(User $user, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $merchantId = (string) $merchant->id;
        $merchantType = $this->merchantType($merchant);

        $businessName = trim((string) ($data['business_name'] ?? $data['businessName'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $photoUrl = trim((string) ($data['photo_url'] ?? $data['photoUrl'] ?? ''));
        $openTime = trim((string) ($data['open_time'] ?? $data['openTime'] ?? '08:00')) ?: '08:00';
        $closeTime = trim((string) ($data['close_time'] ?? $data['closeTime'] ?? '21:00')) ?: '21:00';
        $latitude = $this->nullableFloat($data['latitude'] ?? null);
        $longitude = $this->nullableFloat($data['longitude'] ?? null);
        $categories = $data['categories'] ?? [];

        if ($businessName === '') {
            throw new RuntimeException('Nama merchant wajib diisi', 400);
        }

        if (! is_array($categories)) {
            $categories = [];
        }

        $categories = array_values(array_filter(array_map(
            fn (mixed $item): string => trim((string) $item),
            $categories,
        )));

        if ($categories === []) {
            $categories = $this->defaultCategories($merchantType);
        }

        $categoryRaw = implode(',', $categories);
        $now = now();

        $merchantAttributes = [
            'updated_at' => $now,
        ];
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'business_name', $businessName);
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'description', $description);
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'phone', $this->nullableString($phone));
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'address', $this->nullableString($address));
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'photo_url', $this->nullableString($photoUrl));
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'latitude', $latitude);
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'longitude', $longitude);
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'open_time', $openTime);
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'close_time', $closeTime);
        $this->assignIfColumnExists($merchantAttributes, 'merchants', 'service_categories', $categoryRaw);

        DB::table('merchants')
            ->where('id', $merchantId)
            ->update($merchantAttributes);

        if (Schema::hasTable('users')) {
            $userAttributes = [
                'updated_at' => $now,
            ];
            $this->assignIfColumnExists($userAttributes, 'users', 'display_name', $businessName);
            $this->assignIfColumnExists($userAttributes, 'users', 'phone', $this->nullableString($phone));
            $this->assignIfColumnExists($userAttributes, 'users', 'address', $this->nullableString($address));
            $this->assignIfColumnExists($userAttributes, 'users', 'latitude', $latitude);
            $this->assignIfColumnExists($userAttributes, 'users', 'longitude', $longitude);

            DB::table('users')
                ->where('id', $user->id)
                ->update($userAttributes);
        }

        $updated = DB::table('merchants')->where('id', $merchantId)->first();
        if (! $updated) {
            throw new RuntimeException('Profil merchant tidak ditemukan', 404);
        }

        $this->syncMerchantPlace($updated);

        return $this->profilePayload($updated, $user);
    }

    /**
     * @return array<string, mixed>
     */
    private function profilePayload(object $merchant, User $user): array
    {
        $merchantId = (string) $merchant->id;
        $type = $this->merchantType($merchant);
        $summary = $this->ratingSummary($merchantId);
        $serviceCategories = Schema::hasColumn('merchants', 'service_categories')
            ? ($merchant->service_categories ?? null)
            : null;

        return [
            'id' => $merchantId,
            'merchantCode' => Schema::hasColumn('merchants', 'merchant_code')
                ? (string) ($merchant->merchant_code ?? '')
                : '',
            'merchantType' => $type,
            'businessName' => (string) ($merchant->business_name ?? $user->display_name ?? 'Merchant'),
            'description' => Schema::hasColumn('merchants', 'description')
                ? (string) ($merchant->description ?? '')
                : '',
            'phone' => Schema::hasColumn('merchants', 'phone')
                ? (string) ($merchant->phone ?? '')
                : '',
            'address' => Schema::hasColumn('merchants', 'address')
                ? (string) ($merchant->address ?? '')
                : '',
            'latitude' => Schema::hasColumn('merchants', 'latitude') && isset($merchant->latitude)
                ? (float) $merchant->latitude
                : null,
            'longitude' => Schema::hasColumn('merchants', 'longitude') && isset($merchant->longitude)
                ? (float) $merchant->longitude
                : null,
            'photoUrl' => Schema::hasColumn('merchants', 'photo_url')
                ? (string) ($merchant->photo_url ?? '')
                : '',
            'openTime' => Schema::hasColumn('merchants', 'open_time')
                ? (string) ($merchant->open_time ?? '08:00')
                : '08:00',
            'closeTime' => Schema::hasColumn('merchants', 'close_time')
                ? (string) ($merchant->close_time ?? '21:00')
                : '21:00',
            'categories' => $this->merchantCategories($serviceCategories, $type),
            'rating' => $summary['rating'],
            'reviewCount' => $summary['reviewCount'],
            'status' => Schema::hasColumn('merchants', 'status')
                ? (string) ($merchant->status ?? 'active')
                : 'active',
            'email' => (string) ($user->email ?? ''),
        ];
    }

    /**
     * @return array{rating: float, reviewCount: int}
     */
    private function ratingSummary(string $merchantId): array
    {
        if (! Schema::hasTable('merchant_reviews')) {
            return ['rating' => 0.0, 'reviewCount' => 0];
        }

        $query = DB::table('merchant_reviews')->where('merchant_id', $merchantId);
        if (Schema::hasColumn('merchant_reviews', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        $stats = (clone $query)
            ->selectRaw('AVG(rating) AS rating, COUNT(*) AS total')
            ->first();

        return [
            'rating' => round((float) ($stats->rating ?? 0), 1),
            'reviewCount' => (int) ($stats->total ?? 0),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function merchantCategories(?string $raw, string $type): array
    {
        if ($raw === null || trim($raw) === '') {
            return $this->defaultCategories($type);
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('strval', $decoded)));
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    /**
     * @return array<int, string>
     */
    private function defaultCategories(string $type): array
    {
        return $type === 'laundry'
            ? ['Laundry Kiloan', 'Antar Jemput']
            : ['Paket Bulanan', 'Menu Harian'];
    }

    private function merchantType(object $merchant): string
    {
        $type = strtolower(trim((string) ($merchant->merchant_type ?? 'laundry')));

        return in_array($type, ['laundry', 'catering'], true) ? $type : 'laundry';
    }

    private function syncMerchantPlace(object $merchant): void
    {
        $type = $this->merchantType($merchant);
        $merchantId = (string) $merchant->id;
        $name = trim((string) ($merchant->business_name ?? 'Merchant'));
        $address = Schema::hasColumn('merchants', 'address')
            ? trim((string) ($merchant->address ?? ''))
            : '';
        $rating = $this->ratingSummary($merchantId)['rating'];
        $image = Schema::hasColumn('merchants', 'photo_url')
            ? (string) ($merchant->photo_url ?? '')
            : '';
        $placeImage = strlen($image) > 60000 ? '' : $image;
        $openTime = Schema::hasColumn('merchants', 'open_time')
            ? (string) ($merchant->open_time ?? '08:00')
            : '08:00';
        $closeTime = Schema::hasColumn('merchants', 'close_time')
            ? (string) ($merchant->close_time ?? '21:00')
            : '21:00';
        $openHours = $openTime.' - '.$closeTime;
        $latitude = Schema::hasColumn('merchants', 'latitude') && isset($merchant->latitude)
            ? (float) $merchant->latitude
            : null;
        $longitude = Schema::hasColumn('merchants', 'longitude') && isset($merchant->longitude)
            ? (float) $merchant->longitude
            : null;
        $now = now();

        if ($type === 'laundry' && Schema::hasTable('laundry_places')) {
            $payload = [
                'id' => $merchantId,
                'name' => $name,
                'address' => $address,
                'rating' => $rating,
                'distance_km' => 0,
                'open_hours' => $openHours,
                'merchant_id' => $merchantId,
                'updated_at' => $now,
            ];
            $this->assignPlaceColumn($payload, 'laundry_places', 'image_url', $placeImage);
            $this->assignPlaceColumn($payload, 'laundry_places', 'latitude', $latitude);
            $this->assignPlaceColumn($payload, 'laundry_places', 'longitude', $longitude);
            if (Schema::hasColumn('laundry_places', 'created_at') && ! DB::table('laundry_places')->where('id', $merchantId)->exists()) {
                $payload['created_at'] = $now;
            }
            DB::table('laundry_places')->updateOrInsert(['id' => $merchantId], $payload);
        }

        if ($type === 'catering' && Schema::hasTable('catering_places')) {
            $categories = Schema::hasColumn('merchants', 'service_categories')
                ? $this->merchantCategories($merchant->service_categories ?? null, $type)
                : [];
            $specialty = implode(', ', $categories);

            $payload = [
                'id' => $merchantId,
                'name' => $name,
                'address' => $address,
                'specialty' => $specialty,
                'rating' => $rating,
                'distance_km' => 0,
                'min_order_portion' => 1,
                'merchant_id' => $merchantId,
                'updated_at' => $now,
            ];
            $this->assignPlaceColumn($payload, 'catering_places', 'image_url', $placeImage);
            $this->assignPlaceColumn($payload, 'catering_places', 'latitude', $latitude);
            $this->assignPlaceColumn($payload, 'catering_places', 'longitude', $longitude);
            if (Schema::hasColumn('catering_places', 'created_at') && ! DB::table('catering_places')->where('id', $merchantId)->exists()) {
                $payload['created_at'] = $now;
            }
            DB::table('catering_places')->updateOrInsert(['id' => $merchantId], $payload);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assignPlaceColumn(array &$payload, string $table, string $column, mixed $value): void
    {
        if (Schema::hasColumn($table, $column)) {
            $payload[$column] = $value;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assignIfColumnExists(array &$attributes, string $table, string $column, mixed $value): void
    {
        if (Schema::hasColumn($table, $column)) {
            $attributes[$column] = $value;
        }
    }

    private function nullableString(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }
}

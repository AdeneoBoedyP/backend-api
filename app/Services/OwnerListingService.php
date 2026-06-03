<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class OwnerListingService
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listings(User $user): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureListingsTable();

        return DB::table('kos_listings')
            ->where('owner_id', $ownerId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (object $row): array => $this->listingPayload($row))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function listing(User $user, string $id): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureListingsTable();

        $row = $this->findListingRow($ownerId, $id);
        if (! $row) {
            throw new RuntimeException('Kos tidak ditemukan', 404);
        }

        return $this->listingPayload($row);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createListing(User $user, array $data): array
    {
        $this->ownerContext->requireVerifiedOwner($user);
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureListingsTable();

        $normalized = $this->normalizeCreateInput($data, $user);
        $id = (string) Str::uuid();
        $accessCode = $this->generateAccessCode($id);
        $now = now();

        $attributes = [
            'id' => $id,
            'owner_id' => $ownerId,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->assignIfColumnExists($attributes, 'access_code', $accessCode);
        $this->assignIfColumnExists($attributes, 'title', $normalized['title']);
        $this->assignIfColumnExists($attributes, 'location', $normalized['location']);
        $this->assignIfColumnExists($attributes, 'description', $normalized['description']);
        $this->assignIfColumnExists($attributes, 'price_per_month', $normalized['price_per_month']);
        $this->assignIfColumnExists($attributes, 'rating', $normalized['rating']);
        $this->assignIfColumnExists($attributes, 'owner_contact', $normalized['owner_contact']);

        DB::table('kos_listings')->insert($attributes);

        $row = $this->findListingRow($ownerId, $id);
        if (! $row) {
            throw new RuntimeException('Kos tidak ditemukan', 404);
        }

        return $this->listingPayload($row);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateListing(User $user, string $id, array $data): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureListingsTable();

        if (! $this->findListingRow($ownerId, $id)) {
            throw new RuntimeException('Kos tidak ditemukan atau bukan milik Anda', 403);
        }

        $attributes = $this->buildUpdateAttributes($data);
        if ($attributes === []) {
            throw new RuntimeException('Tidak ada field yang diupdate', 400);
        }

        $attributes['updated_at'] = now();

        DB::table('kos_listings')
            ->where('id', $id)
            ->where('owner_id', $ownerId)
            ->update($attributes);

        $row = $this->findListingRow($ownerId, $id);
        if (! $row) {
            throw new RuntimeException('Kos tidak ditemukan', 404);
        }

        return $this->listingPayload($row);
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteListing(User $user, string $id): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureListingsTable();

        if (! $this->findListingRow($ownerId, $id)) {
            throw new RuntimeException('Kos tidak ditemukan atau bukan milik Anda', 403);
        }

        DB::table('kos_listings')
            ->where('id', $id)
            ->where('owner_id', $ownerId)
            ->delete();

        return ['id' => $id];
    }

    private function findListingRow(string $ownerId, string $id): ?object
    {
        return DB::table('kos_listings')
            ->where('id', $id)
            ->where('owner_id', $ownerId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, location: string, description: string, price_per_month: int, rating: float, owner_contact: string}
     */
    private function normalizeCreateInput(array $data, User $user): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $location = trim((string) ($data['location'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $pricePerMonth = (int) ($data['price_per_month'] ?? $data['pricePerMonth'] ?? 0);
        $ownerContact = trim((string) ($data['owner_contact'] ?? $data['ownerContact'] ?? ''));
        $rating = isset($data['rating']) ? (float) $data['rating'] : 0.0;

        if ($ownerContact === '') {
            $ownerContact = trim((string) ($user->phone ?? ''));
        }
        if ($ownerContact === '') {
            $ownerContact = trim((string) ($user->email ?? ''));
        }

        if ($title === '') {
            throw new RuntimeException('title wajib diisi', 400);
        }
        if ($location === '') {
            throw new RuntimeException('location wajib diisi', 400);
        }
        if ($description === '') {
            throw new RuntimeException('description wajib diisi', 400);
        }
        if ($pricePerMonth <= 0) {
            throw new RuntimeException('price_per_month harus lebih dari 0', 400);
        }
        if ($ownerContact === '') {
            throw new RuntimeException('owner_contact wajib diisi', 400);
        }

        return [
            'title' => $title,
            'location' => $location,
            'description' => $description,
            'price_per_month' => $pricePerMonth,
            'rating' => $rating,
            'owner_contact' => $ownerContact,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildUpdateAttributes(array $data): array
    {
        $attributes = [];

        if (array_key_exists('title', $data)) {
            $this->assignIfColumnExists($attributes, 'title', trim((string) $data['title']));
        }
        if (array_key_exists('location', $data)) {
            $this->assignIfColumnExists($attributes, 'location', trim((string) $data['location']));
        }
        if (array_key_exists('description', $data)) {
            $this->assignIfColumnExists($attributes, 'description', trim((string) $data['description']));
        }
        if (array_key_exists('price_per_month', $data) || array_key_exists('pricePerMonth', $data)) {
            $this->assignIfColumnExists(
                $attributes,
                'price_per_month',
                (int) ($data['price_per_month'] ?? $data['pricePerMonth'] ?? 0),
            );
        }
        if (array_key_exists('owner_contact', $data) || array_key_exists('ownerContact', $data)) {
            $this->assignIfColumnExists(
                $attributes,
                'owner_contact',
                trim((string) ($data['owner_contact'] ?? $data['ownerContact'] ?? '')),
            );
        }
        if (array_key_exists('rating', $data)) {
            $this->assignIfColumnExists($attributes, 'rating', (float) $data['rating']);
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function listingPayload(object $row): array
    {
        $accessCode = '';
        if (Schema::hasColumn('kos_listings', 'access_code')) {
            $accessCode = (string) ($row->access_code ?? '');
            if ($accessCode === '' && isset($row->id)) {
                $accessCode = $this->generateAccessCode((string) $row->id);
            }
        }

        return [
            'id' => (string) ($row->id ?? ''),
            'ownerId' => (string) ($row->owner_id ?? ''),
            'title' => (string) ($row->title ?? ''),
            'location' => (string) ($row->location ?? ''),
            'description' => (string) ($row->description ?? ''),
            'pricePerMonth' => (int) ($row->price_per_month ?? 0),
            'rating' => (float) ($row->rating ?? 0),
            'accessCode' => $accessCode,
            'ownerContact' => Schema::hasColumn('kos_listings', 'owner_contact')
                ? (string) ($row->owner_contact ?? '')
                : '',
            'createdAt' => isset($row->created_at) ? (string) $row->created_at : null,
            'updatedAt' => isset($row->updated_at) ? (string) $row->updated_at : null,
        ];
    }

    private function generateAccessCode(string $id): string
    {
        $token = strtoupper(substr(str_replace('-', '', $id), 0, 6));

        return 'KOS-'.$token;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assignIfColumnExists(array &$attributes, string $column, mixed $value): void
    {
        if (Schema::hasColumn('kos_listings', $column)) {
            $attributes[$column] = $value;
        }
    }

    private function ensureListingsTable(): void
    {
        if (! Schema::hasTable('kos_listings')) {
            throw new RuntimeException('Tabel kos_listings belum tersedia', 500);
        }
    }
}

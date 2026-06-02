<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class MerchantLaundryEstimateService
{
    public function __construct(
        private readonly MerchantContextService $merchantContext,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function estimates(User $user): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();

        return DB::table('laundry_service_estimates')
            ->where('merchant_id', (string) $merchant->id)
            ->orderByDesc('is_active')
            ->orderBy('service_name')
            ->get()
            ->map(fn (object $row): array => $this->estimatePayload($row))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createEstimate(User $user, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();

        $normalized = $this->normalizeInput($data);
        $merchantId = (string) $merchant->id;
        $id = (string) Str::uuid();
        $now = now();

        DB::table('laundry_service_estimates')->insert([
            'id' => $id,
            'merchant_id' => $merchantId,
            'service_name' => $normalized['service_name'],
            'min_hours' => $normalized['min_hours'],
            'max_hours' => $normalized['max_hours'],
            'is_active' => $normalized['is_active'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['id' => $id];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateEstimate(User $user, string $id, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();

        $merchantId = (string) $merchant->id;
        $existing = $this->findEstimateRow($merchantId, $id);
        if (! $existing) {
            throw new RuntimeException('Estimasi tidak ditemukan', 404);
        }

        $normalized = $this->normalizeInput($data);

        DB::table('laundry_service_estimates')
            ->where('id', $id)
            ->where('merchant_id', $merchantId)
            ->update([
                'service_name' => $normalized['service_name'],
                'min_hours' => $normalized['min_hours'],
                'max_hours' => $normalized['max_hours'],
                'is_active' => $normalized['is_active'],
                'updated_at' => now(),
            ]);

        return ['id' => $id];
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteEstimate(User $user, string $id): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();

        $merchantId = (string) $merchant->id;
        $existing = $this->findEstimateRow($merchantId, $id);
        if (! $existing) {
            throw new RuntimeException('Estimasi tidak ditemukan', 404);
        }

        DB::table('laundry_service_estimates')
            ->where('id', $id)
            ->where('merchant_id', $merchantId)
            ->update([
                'is_active' => 0,
                'updated_at' => now(),
            ]);

        return ['id' => $id];
    }

    private function findEstimateRow(string $merchantId, string $id): ?object
    {
        return DB::table('laundry_service_estimates')
            ->where('id', $id)
            ->where('merchant_id', $merchantId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{service_name: string, min_hours: int, max_hours: int, is_active: int}
     */
    private function normalizeInput(array $data): array
    {
        $serviceName = trim((string) ($data['service_name'] ?? $data['serviceName'] ?? ''));
        $minHours = (int) ($data['min_hours'] ?? $data['minHours'] ?? 0);
        $maxHours = (int) ($data['max_hours'] ?? $data['maxHours'] ?? 0);

        $isActive = 1;
        if (array_key_exists('is_active', $data)) {
            $isActive = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        } elseif (array_key_exists('isActive', $data)) {
            $isActive = filter_var($data['isActive'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }

        if ($serviceName === '' || $maxHours <= 0) {
            throw new RuntimeException('Nama layanan dan estimasi wajib diisi', 400);
        }

        if ($minHours <= 0) {
            $minHours = 1;
        }

        return [
            'service_name' => $serviceName,
            'min_hours' => $minHours,
            'max_hours' => $maxHours,
            'is_active' => $isActive,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function estimatePayload(object $row): array
    {
        $minHours = (int) ($row->min_hours ?? 0);
        $maxHours = (int) ($row->max_hours ?? 0);
        $serviceName = (string) ($row->service_name ?? '');
        $label = $serviceName;

        if ($label === '' && $minHours > 0) {
            if ($maxHours <= 24) {
                $label = 'Estimasi '.$minHours.($maxHours > $minHours ? '-'.$maxHours : '').' jam';
            } else {
                $label = 'Estimasi '
                    .max(1, (int) ceil($minHours / 24))
                    .'-'
                    .max(1, (int) ceil($maxHours / 24))
                    .' hari';
            }
        }

        return [
            'id' => (string) ($row->id ?? ''),
            'serviceName' => $serviceName,
            'minHours' => $minHours,
            'maxHours' => $maxHours,
            'estimateLabel' => $label,
            'isActive' => (int) ($row->is_active ?? 1) === 1,
        ];
    }

    private function ensureTable(): void
    {
        if (! Schema::hasTable('laundry_service_estimates')) {
            throw new RuntimeException(
                'Tabel estimasi belum tersedia. Jalankan migrasi database.',
                500,
            );
        }
    }
}

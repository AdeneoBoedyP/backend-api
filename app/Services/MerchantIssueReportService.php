<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class MerchantIssueReportService
{
    private const TABLE = 'merchant_issue_reports';

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function store(User $user, array $data): array
    {
        $this->ensureTable();

        $orderId = trim((string) ($data['order_id'] ?? $data['orderId'] ?? ''));
        if ($orderId === '') {
            throw new RuntimeException('Pesanan wajib dipilih untuk membuat pengaduan.', 422);
        }

        $context = $this->orderContext($user, $orderId);
        $serviceType = $this->normalizeServiceType(
            $data['service_type']
                ?? $data['serviceType']
                ?? $data['service']
                ?? $context['service_type']
                ?? $context['merchant_type']
                ?? ''
        );
        $reason = trim((string) ($data['reason'] ?? $data['alasan'] ?? ''));
        if (mb_strlen($reason) < 8) {
            throw new RuntimeException('Alasan pengaduan minimal 8 karakter.', 422);
        }

        $serviceName = trim((string) (
            $data['service_name']
            ?? $data['serviceName']
            ?? $data['product_name']
            ?? $context['service_name']
            ?? ''
        ));
        if ($serviceName === '') {
            $serviceName = $serviceType === 'catering' ? 'Paket Catering' : 'Layanan Laundry';
        }

        $photoUrl = trim((string) ($data['photo_url'] ?? $data['photoUrl'] ?? ''));
        $photoUrls = $this->photoUrls($data, $photoUrl);
        if ($photoUrl === '' && $photoUrls !== []) {
            $photoUrl = $photoUrls[0];
        }

        $now = now();
        $row = [
            'id' => (string) Str::uuid(),
            'user_id' => (string) $user->id,
            'user_name' => trim((string) ($user->display_name ?? $user->name ?? 'User')),
            'user_email' => (string) ($user->email ?? ''),
            'order_id' => $orderId,
            'order_code' => (string) ($context['order_code'] ?? ''),
            'merchant_id' => (string) ($context['merchant_id'] ?? ''),
            'merchant_name' => (string) ($context['merchant_name'] ?? 'Merchant'),
            'service_type' => $serviceType,
            'service_name' => $serviceName,
            'reason' => $reason,
            'photo_url' => $photoUrl,
            'photo_urls' => $photoUrls === [] ? null : json_encode($photoUrls),
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        DB::table(self::TABLE)->insert($row);

        return $this->payload((object) $row);
    }

    /**
     * @param  array{service_type?: string|null, status?: string|null, search?: string|null}  $filters
     */
    public function paginateForAdmin(array $filters = []): LengthAwarePaginator
    {
        $this->ensureTable();

        $query = DB::table(self::TABLE)->orderByDesc('created_at');

        $serviceType = $this->nullableFilter($filters['service_type'] ?? null);
        if ($serviceType !== null) {
            $query->where('service_type', $serviceType);
        }

        $status = $this->nullableFilter($filters['status'] ?? null);
        if ($status !== null) {
            $query->where('status', $status);
        }

        $search = $this->nullableFilter($filters['search'] ?? null);
        if ($search !== null) {
            $query->where(function ($query) use ($search): void {
                $query->where('merchant_name', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('user_email', 'like', "%{$search}%")
                    ->orWhere('service_name', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('order_code', 'like', "%{$search}%");
            });
        }

        return $query->paginate(12)->withQueryString();
    }

    /**
     * @return array<string, int>
     */
    public function stats(): array
    {
        $this->ensureTable();

        return [
            'total' => DB::table(self::TABLE)->count(),
            'open' => DB::table(self::TABLE)->where('status', 'open')->count(),
            'laundry' => DB::table(self::TABLE)->where('service_type', 'laundry')->count(),
            'catering' => DB::table(self::TABLE)->where('service_type', 'catering')->count(),
        ];
    }

    private function ensureTable(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            Schema::create(self::TABLE, function (Blueprint $table): void {
                $table->string('id', 36)->primary();
                $table->string('user_id', 36)->nullable()->index();
                $table->string('user_name')->nullable();
                $table->string('user_email')->nullable()->index();
                $table->string('order_id', 36)->nullable()->index();
                $table->string('order_code', 60)->nullable()->index();
                $table->string('merchant_id', 36)->nullable()->index();
                $table->string('merchant_name')->nullable();
                $table->string('service_type', 30)->index();
                $table->string('service_name')->nullable();
                $table->text('reason');
                $table->longText('photo_url')->nullable();
                $table->longText('photo_urls')->nullable();
                $table->string('status', 30)->default('open')->index();
                $table->timestamps();
            });

            return;
        }

        $this->addColumnIfMissing('photo_urls', fn (Blueprint $table) => $table->longText('photo_urls')->nullable());
        $this->addColumnIfMissing('order_code', fn (Blueprint $table) => $table->string('order_code', 60)->nullable()->index());
    }

    private function addColumnIfMissing(string $column, callable $definition): void
    {
        if (Schema::hasColumn(self::TABLE, $column)) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table) use ($definition): void {
            $definition($table);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function orderContext(User $user, string $orderId): array
    {
        if (! Schema::hasTable('orders')) {
            throw new RuntimeException('Tabel pesanan belum tersedia.', 500);
        }

        $query = DB::table('orders as o')
            ->leftJoin('merchants as m', 'm.id', '=', 'o.merchant_id')
            ->whereRaw('CAST(o.id AS CHAR) = ?', [$orderId]);

        if (Schema::hasColumn('orders', 'user_id')) {
            $query->where('o.user_id', (string) $user->id);
        }

        $order = $query
            ->select([
                'o.id',
                'o.order_code',
                'o.merchant_id',
                'o.service_type',
                'm.business_name as merchant_name',
                'm.merchant_type',
            ])
            ->first();

        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan untuk akun ini.', 404);
        }

        return [
            'order_code' => (string) ($order->order_code ?? ''),
            'merchant_id' => (string) ($order->merchant_id ?? ''),
            'merchant_name' => (string) ($order->merchant_name ?? 'Merchant'),
            'service_type' => (string) ($order->service_type ?? ''),
            'merchant_type' => (string) ($order->merchant_type ?? ''),
            'service_name' => $this->firstOrderItemName((string) $order->id),
        ];
    }

    private function firstOrderItemName(string $orderId): string
    {
        if (! Schema::hasTable('order_items') || ! Schema::hasTable('products')) {
            return '';
        }

        $names = DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->whereRaw('CAST(oi.order_id AS CHAR) = ?', [$orderId])
            ->pluck('p.nama_produk')
            ->filter()
            ->map(fn (mixed $name): string => trim((string) $name))
            ->filter()
            ->unique()
            ->values();

        return $names->implode(', ');
    }

    private function normalizeServiceType(mixed $value): string
    {
        $type = strtolower(trim((string) $value));
        if (! in_array($type, ['laundry', 'catering'], true)) {
            throw new RuntimeException('Jenis layanan pengaduan tidak valid.', 422);
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function photoUrls(array $data, string $photoUrl): array
    {
        $raw = $data['photo_urls'] ?? $data['photoUrls'] ?? null;
        $items = [];
        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            $items = is_array($decoded) ? $decoded : preg_split('/\r?\n/', $raw);
        }

        if ($photoUrl !== '') {
            array_unshift($items, $photoUrl);
        }

        return collect($items)
            ->map(fn (mixed $url): string => trim((string) $url))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function nullableFilter(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'orderId' => (string) ($row->order_id ?? ''),
            'orderCode' => (string) ($row->order_code ?? ''),
            'merchantId' => (string) ($row->merchant_id ?? ''),
            'merchantName' => (string) ($row->merchant_name ?? ''),
            'serviceType' => (string) ($row->service_type ?? ''),
            'serviceName' => (string) ($row->service_name ?? ''),
            'reason' => (string) ($row->reason ?? ''),
            'photoUrl' => (string) ($row->photo_url ?? ''),
            'status' => (string) ($row->status ?? 'open'),
            'createdAt' => (string) ($row->created_at ?? ''),
        ];
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class UserBillingService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function billings(User $user): array
    {
        if (! $this->coreTablesAvailable()) {
            return [];
        }

        $this->expireScheduledEndDates((string) $user->id);
        $this->expireOverdueCurrentRegistrations((string) $user->id, Schema::hasTable('payment_history'));

        if (! Schema::hasTable('payment_history')) {
            return $this->generatedCurrentBill((string) $user->id);
        }

        $this->expireOverdueBills((string) $user->id);

        $rows = $this->billingQuery((string) $user->id)
            ->orderByDesc('ph.period_month')
            ->get()
            ->map(function (object $row): array {
                $status = match ((string) $row->payment_status) {
                    'paid' => 'lunas',
                    'cancelled' => 'dibatalkan',
                    default => 'belum_bayar',
                };

                $dueDate = $status === 'belum_bayar'
                    ? $this->paymentWindowBaseForPeriod(
                        (string) $row->period_month,
                        $row->start_date ? (string) $row->start_date : null,
                        (string) ($row->rental_type ?? 'monthly'),
                        (int) ($row->paid_periods ?? 0),
                    )
                    : $this->dueDateForPeriod(
                        (string) $row->period_month,
                        $row->start_date ? (string) $row->start_date : null,
                        (string) ($row->rental_type ?? 'monthly'),
                    );

                $row->active_until = $status === 'belum_bayar'
                    ? $dueDate
                    : $this->activeUntilFromPaidPeriods(
                        $row->start_date ? (string) $row->start_date : null,
                        (string) ($row->rental_type ?? 'monthly'),
                        (int) ($row->paid_periods ?? 0),
                    );

                return $this->billPayload(
                    (string) $row->id,
                    (string) $row->period_month,
                    (float) ($row->amount ?? $row->price_per_month ?? 0),
                    $status,
                    $row->payment_method ? (string) $row->payment_method : null,
                    $row->paid_at ? (string) $row->paid_at : null,
                    $dueDate,
                    (array) $row,
                );
            })
            ->all();

        $activeRoom = $this->activeRoomForUser((string) $user->id);
        $hasPayableBillForActiveRoom = false;

        if ($activeRoom !== null) {
            foreach ($rows as $row) {
                if (($row['status'] ?? '') === 'belum_bayar'
                    && ($row['kosAccessCode'] ?? '') === ($activeRoom->access_code ?? '')
                    && ($row['roomNumber'] ?? '') === ($activeRoom->room_number ?? '')) {
                    $hasPayableBillForActiveRoom = true;
                    break;
                }
            }
        } else {
            foreach ($rows as $row) {
                if (($row['status'] ?? '') === 'belum_bayar') {
                    $hasPayableBillForActiveRoom = true;
                    break;
                }
            }
        }

        return $hasPayableBillForActiveRoom
            ? $rows
            : array_merge($this->generatedCurrentBill((string) $user->id), $rows);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function cancel(User $user, array $data): string
    {
        $billingId = trim((string) ($data['id'] ?? ''));
        if ($billingId === '') {
            throw new RuntimeException('ID tagihan wajib diisi', 400);
        }

        if (! $this->allBillingTablesAvailable()) {
            throw new RuntimeException('Data tagihan belum tersedia', 404);
        }

        $userId = (string) $user->id;
        $this->expireOverdueCurrentRegistrations($userId, true);
        $this->expireOverdueBills($userId);

        if (preg_match('/^generated-(.+)-(\d{4}(?:-\d{2})?(?:-\d{2})?)$/', $billingId, $matches)) {
            return $this->cancelGeneratedBill($userId, $matches[1], $matches[2]);
        }

        $row = DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->where('ph.id', $billingId)
            ->where('rr.user_id', $userId)
            ->select([
                'ph.id',
                'ph.period_month',
                'ph.payment_status',
                'ph.payment_method',
                'rr.id as registration_id',
                'rr.room_id',
                'rr.status as registration_status',
            ])
            ->first();

        if (! $row) {
            return 'Order sudah otomatis dibatalkan karena jatuh tempo.';
        }

        if (($row->payment_status ?? '') === 'cancelled' || ($row->registration_status ?? '') === 'cancelled') {
            return 'Order sudah dibatalkan.';
        }

        if (($row->payment_status ?? '') === 'paid') {
            if (! empty($data['keep_due_date_if_paid'])) {
                $dueDate = substr(trim((string) ($data['paid_until'] ?? '')), 0, 10);
                if ($dueDate === '') {
                    throw new RuntimeException('Tanggal akhir masa sewa wajib dikirim untuk order lunas', 400);
                }

                DB::table('room_registrations')
                    ->where('id', $row->registration_id)
                    ->whereIn('status', ['active', 'approved'])
                    ->where(function ($query) use ($dueDate): void {
                        $query->whereNull('end_date')->orWhere('end_date', '>', $dueDate);
                    })
                    ->update(['end_date' => $dueDate, 'updated_at' => now()]);

                DB::table('payment_history')
                    ->where('registration_id', $row->registration_id)
                    ->where('period_month', '>', $row->period_month)
                    ->whereNotIn('payment_status', ['paid', 'cancelled'])
                    ->update([
                        'payment_status' => 'cancelled',
                        'payment_method' => null,
                        'paid_at' => null,
                    ]);

                return 'Sewa tidak akan diperpanjang. Masa aktif tetap sampai ' . $dueDate . '.';
            }

            throw new RuntimeException('Tagihan sudah dibayar dan tidak dapat dibatalkan tanpa mempertahankan tanggal jatuh tempo.', 400);
        }

        $activeUntil = $this->getActiveUntil($userId);
        if ($activeUntil !== null && $activeUntil >= Carbon::today()->toDateString()) {
            DB::transaction(function () use ($billingId, $row, $activeUntil): void {
                DB::table('payment_history')
                    ->where('id', $billingId)
                    ->whereNotIn('payment_status', ['paid', 'cancelled'])
                    ->update([
                        'payment_status' => 'cancelled',
                        'payment_method' => null,
                        'paid_at' => null,
                    ]);

                DB::table('room_registrations')
                    ->where('id', $row->registration_id)
                    ->whereIn('status', ['active', 'approved'])
                    ->where(function ($query) use ($activeUntil): void {
                        $query->whereNull('end_date')->orWhere('end_date', '>', $activeUntil);
                    })
                    ->update(['end_date' => $activeUntil, 'updated_at' => now()]);
            });

            return 'Sewa tidak akan diperpanjang. Masa aktif tetap sampai ' . $activeUntil . '.';
        }

        DB::transaction(function () use ($billingId, $row): void {
            DB::table('payment_history')
                ->where('id', $billingId)
                ->where('payment_status', '<>', 'paid')
                ->update([
                    'payment_status' => 'cancelled',
                    'payment_method' => null,
                    'paid_at' => null,
                ]);

            $this->endRegistrationAndFreeRoom((string) $row->registration_id, (string) $row->room_id, Carbon::today()->toDateString());
        });

        return 'Order berhasil dibatalkan.';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createMidtransPayment(User $user, array $data): array
    {
        $this->ensurePaymentTables();

        $requestedOrderId = trim((string) ($data['order_id'] ?? ''));
        $amount = (int) round((float) ($data['amount'] ?? 0));
        if ($requestedOrderId === '' || $amount <= 0) {
            throw new RuntimeException('order_id dan amount wajib diisi', 400);
        }

        $paymentMethod = trim((string) ($data['payment_method'] ?? 'QRIS'));
        $billingId = $this->resolveBillingIdForPayment($requestedOrderId, (string) $user->id, $amount);

        $orderSuffix = date('His') . mt_rand(100, 999);
        $maxBillingIdLength = 50 - strlen('PAY--') - strlen($orderSuffix);
        $midtransBillingId = strlen($billingId) > $maxBillingIdLength
            ? substr($billingId, 0, $maxBillingIdLength)
            : $billingId;
        $midtransOrderId = 'PAY-' . $midtransBillingId . '-' . $orderSuffix;

        $items = [[
            'id' => 'item-1',
            'price' => $amount,
            'quantity' => 1,
            'name' => 'Pembayaran Tagihan',
        ]];
        $customerName = $this->validCustomerName(
            (string) ($data['customer_name'] ?? ''),
            (string) ($user->display_name ?? 'User'),
        );
        $customerEmail = $this->validCustomerEmail(
            trim((string) ($data['customer_email'] ?? '')) !== ''
                ? (string) $data['customer_email']
                : (string) ($user->email ?? ''),
            (string) $user->id,
        );

        $paymentData = $this->createMidtransTransaction([
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $customerName,
                'email' => $customerEmail,
            ],
            'item_details' => $items,
            'enabled_payments' => $this->billingEnabledPayments($paymentMethod),
        ]);

        $redirectUrl = $paymentData['redirect_url'] ?? null;
        if (! is_string($redirectUrl) || $redirectUrl === '') {
            throw new RuntimeException('Gagal membuat transaksi Midtrans', 500);
        }

        return [
            'payment_url' => $redirectUrl,
            'order_id' => $midtransOrderId,
            'billing_id' => $billingId,
            'payment_method' => $paymentMethod,
            'enabled_payments' => $this->billingEnabledPayments($paymentMethod),
            'midtrans_config' => $this->midtransConfig(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function syncMidtransStatus(User $user, array $data): array
    {
        $this->ensurePaymentTables();

        $midtransOrderId = trim((string) ($data['midtrans_order_id'] ?? ''));
        if ($midtransOrderId === '') {
            throw new RuntimeException('midtrans_order_id wajib diisi', 400);
        }

        $statusData = $this->getMidtransTransactionStatus($midtransOrderId);
        $transactionStatus = strtolower((string) ($statusData['transaction_status'] ?? ''));
        $paymentType = (string) ($statusData['payment_type'] ?? '');
        $billingId = $this->billingIdFromMidtransOrderId($midtransOrderId);
        $localStatus = in_array($transactionStatus, ['capture', 'settlement'], true) ? 'paid' : 'unpaid';

        $affected = DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->where('ph.id', $billingId)
            ->where('rr.user_id', (string) $user->id)
            ->whereIn('rr.status', ['active', 'approved', 'pending'])
            ->where('ph.payment_status', '<>', 'cancelled')
            ->update([
                'ph.payment_status' => $localStatus,
                'ph.payment_method' => $paymentType !== '' ? $paymentType : null,
                'ph.paid_at' => $localStatus === 'paid' ? DB::raw('COALESCE(ph.paid_at, NOW())') : DB::raw('ph.paid_at'),
                'rr.status' => $localStatus === 'paid' ? 'active' : DB::raw('rr.status'),
                'rr.start_date' => $localStatus === 'paid' ? DB::raw('COALESCE(rr.start_date, CURDATE())') : DB::raw('rr.start_date'),
                'rr.end_date' => $localStatus === 'paid' ? null : DB::raw('rr.end_date'),
                'rr.updated_at' => now(),
            ]);

        return [
            'billing_id' => $billingId,
            'midtrans_order_id' => $midtransOrderId,
            'transaction_status' => $transactionStatus,
            'payment_status' => $localStatus,
            'payment_type' => $paymentType,
            'updated' => $affected > 0,
        ];
    }

    private function billingQuery(string $userId)
    {
        return DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.user_id', $userId)
            ->where(function ($query): void {
                $query->whereIn('rr.status', ['active', 'approved'])
                    ->orWhere(function ($query): void {
                        $query->where('rr.status', 'cancelled')
                            ->where('ph.payment_status', 'cancelled');
                    });
            })
            ->select([
                'ph.id',
                'ph.amount',
                'ph.period_month',
                'ph.payment_status',
                'ph.payment_method',
                'ph.paid_at',
                'k.title as kos_name',
                'k.access_code',
                'r.room_number',
                'r.room_type',
                'r.price_per_month',
                'r.rental_type',
                'rr.id as registration_id',
                'rr.status as registration_status',
                'rr.start_date',
                DB::raw("(SELECT COUNT(*) FROM payment_history paid_ph WHERE paid_ph.registration_id = rr.id AND paid_ph.payment_status = 'paid') as paid_periods"),
            ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function generatedCurrentBill(string $userId): array
    {
        $room = $this->activeRoomForUser($userId);
        if (! $room || ! empty($room->end_date)) {
            return [];
        }

        $rentalType = (string) ($room->rental_type ?? 'monthly');
        $startDate = $room->start_date ? (string) $room->start_date : null;
        $start = $this->validDate($startDate) ? Carbon::parse($startDate) : Carbon::today();
        $period = $this->periodKeyFromDate($start, $rentalType);
        $paidPeriods = 0;

        if (Schema::hasTable('payment_history')) {
            $summary = DB::table('payment_history')
                ->where('registration_id', $room->registration_id)
                ->selectRaw("SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_periods")
                ->selectRaw("SUM(CASE WHEN payment_status NOT IN ('paid', 'cancelled') THEN 1 ELSE 0 END) as open_bills")
                ->first();

            if ($summary) {
                if ((int) ($summary->open_bills ?? 0) > 0) {
                    return [];
                }
                $paidPeriods = (int) ($summary->paid_periods ?? 0);
                $lastActiveUntil = $this->activeUntilFromPaidPeriods($startDate, $rentalType, $paidPeriods);
                if ($lastActiveUntil !== null) {
                    $period = $this->periodKeyFromDate(Carbon::parse($lastActiveUntil), $rentalType);
                }
            }
        }

        $dueDate = $this->paymentWindowBaseForPeriod($period, $startDate, $rentalType, $paidPeriods);
        $roomArray = (array) $room;
        $roomArray['active_until'] = $dueDate;

        return [$this->billPayload(
            'generated-' . $room->registration_id . '-' . $period,
            $period,
            (float) $room->price_per_month,
            'belum_bayar',
            null,
            null,
            $dueDate,
            $roomArray,
        )];
    }

    private function activeRoomForUser(string $userId): ?object
    {
        if (! $this->coreTablesAvailable()) {
            return null;
        }

        return DB::table('room_registrations as rr')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.user_id', $userId)
            ->whereIn('rr.status', ['active', 'approved'])
            ->whereNull('rr.end_date')
            ->orderByDesc('rr.updated_at')
            ->orderByDesc('rr.registered_at')
            ->select([
                'rr.id as registration_id',
                'rr.status as registration_status',
                'rr.start_date',
                'rr.end_date',
                'k.title as kos_name',
                'k.access_code',
                'r.room_number',
                'r.room_type',
                'r.price_per_month',
                'r.rental_type',
            ])
            ->first();
    }

    /**
     * @param  array<string, mixed>  $room
     * @return array<string, mixed>
     */
    private function billPayload(
        string $id,
        string $period,
        float $amount,
        string $status,
        ?string $paymentMethod,
        ?string $paymentDate,
        string $dueDate,
        array $room,
    ): array {
        $cancelled = $status === 'dibatalkan'
            || ($room['payment_status'] ?? '') === 'cancelled'
            || ($room['registration_status'] ?? '') === 'cancelled';
        if ($cancelled && $status !== 'lunas') {
            $status = 'dibatalkan';
        }

        return [
            'id' => $id,
            'itemDescription' => 'Sewa ' . ($room['kos_name'] ?? 'Kos') . ' - ' . $this->monthName($period),
            'amount' => $amount,
            'dueDate' => $dueDate,
            'activeUntil' => $room['active_until'] ?? null,
            'status' => $status,
            'paymentMethod' => $paymentMethod,
            'paymentDate' => $paymentDate,
            'kosName' => $room['kos_name'] ?? '',
            'kosAccessCode' => $room['access_code'] ?? '',
            'roomNumber' => $room['room_number'] ?? '',
            'roomType' => $room['room_type'] ?? '',
            'registrationStatus' => $room['registration_status'] ?? null,
        ];
    }

    private function monthName(string $period): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $period)) {
            return Carbon::parse($period)->format('d/m/Y');
        }
        if (preg_match('/^\d{4}$/', $period)) {
            return $period;
        }

        $months = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];
        [$year, $month] = explode('-', $period . '-');

        return ($months[$month] ?? $period) . ' ' . $year;
    }

    private function periodKeyFromDate(Carbon $date, string $rentalType): string
    {
        return match ($rentalType) {
            'daily' => $date->format('Y-m-d'),
            'yearly' => $date->format('Y'),
            default => $date->format('Y-m'),
        };
    }

    private function dateFromPeriodKey(string $period, string $rentalType, ?string $startDate = null): Carbon
    {
        $dueDay = 5;
        if ($this->validDate($startDate)) {
            $dueDay = (int) substr((string) $startDate, 8, 2);
            if ($dueDay < 1 || $dueDay > 31) {
                $dueDay = 5;
            }
        }

        if ($rentalType === 'daily') {
            return $this->validDate($period) ? Carbon::parse($period) : Carbon::today();
        }

        if ($rentalType === 'yearly') {
            $monthDay = $this->validDate($startDate) ? substr((string) $startDate, 5, 5) : '01-01';
            return Carbon::createFromFormat('Y-m-d', $period . '-' . $monthDay) ?: Carbon::today();
        }

        $date = Carbon::createFromFormat('Y-m-d', $period . '-01');
        $dueDay = min($dueDay, (int) $date->format('t'));

        return Carbon::createFromFormat('Y-m-d', $period . '-' . sprintf('%02d', $dueDay)) ?: Carbon::today();
    }

    private function dueDateForPeriod(string $period, ?string $startDate = null, string $rentalType = 'monthly'): string
    {
        $date = $this->dateFromPeriodKey($period, $rentalType, $startDate);
        match ($rentalType) {
            'daily' => $date->addDay(),
            'yearly' => $date->addYear(),
            default => $date->addMonth(),
        };

        return $date->toDateString();
    }

    private function activeUntilFromPaidPeriods(?string $startDate, string $rentalType, int $paidPeriods): ?string
    {
        if ($paidPeriods <= 0) {
            return null;
        }

        $date = $this->validDate($startDate) ? Carbon::parse($startDate) : Carbon::today();
        match ($rentalType) {
            'daily' => $date->addDays($paidPeriods),
            'yearly' => $date->addYears($paidPeriods),
            default => $date->addMonths($paidPeriods),
        };

        return $date->toDateString();
    }

    private function expireDateForPeriod(string $period, ?string $startDate = null, string $rentalType = 'monthly'): string
    {
        return Carbon::parse($this->dueDateForPeriod($period, $startDate, $rentalType))->addDay()->toDateString();
    }

    private function paymentWindowBaseForPeriod(string $period, ?string $startDate, string $rentalType, int $paidPeriods): string
    {
        return $this->activeUntilFromPaidPeriods($startDate, $rentalType, $paidPeriods)
            ?? $this->dateFromPeriodKey($period, $rentalType, $startDate)->toDateString();
    }

    private function getActiveUntil(string $userId): ?string
    {
        if (! $this->allBillingTablesAvailable()) {
            return null;
        }

        $row = DB::table('room_registrations as rr')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->join('payment_history as ph', function ($join): void {
                $join->on('ph.registration_id', '=', 'rr.id')
                    ->where('ph.payment_status', 'paid');
            })
            ->where('rr.user_id', $userId)
            ->whereIn('rr.status', ['active', 'approved'])
            ->groupBy('rr.id', 'rr.start_date', 'r.rental_type', 'rr.end_date', 'rr.registered_at')
            ->orderByRaw('CASE WHEN rr.end_date IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('rr.registered_at')
            ->select(['rr.id', 'rr.start_date', 'r.rental_type', DB::raw('COUNT(ph.id) as paid_periods')])
            ->first();

        if (! $row) {
            return null;
        }

        return $this->activeUntilFromPaidPeriods(
            $row->start_date ? (string) $row->start_date : null,
            (string) ($row->rental_type ?? 'monthly'),
            (int) ($row->paid_periods ?? 0),
        );
    }

    private function expireScheduledEndDates(string $userId): void
    {
        if (! $this->coreTablesAvailable()) {
            return;
        }

        $today = Carbon::today()->toDateString();
        $rows = DB::table('room_registrations')
            ->where('user_id', $userId)
            ->whereIn('status', ['active', 'approved'])
            ->whereNotNull('end_date')
            ->where('end_date', '<', $today)
            ->select(['id', 'room_id', 'end_date'])
            ->get();

        foreach ($rows as $row) {
            DB::transaction(fn () => $this->endRegistrationAndFreeRoom((string) $row->id, (string) $row->room_id, (string) $row->end_date));
        }
    }

    private function expireOverdueBills(string $userId): void
    {
        if (! $this->allBillingTablesAvailable()) {
            return;
        }

        $today = Carbon::today()->toDateString();
        $rows = DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.user_id', $userId)
            ->whereIn('rr.status', ['active', 'approved'])
            ->where('ph.payment_status', '<>', 'paid')
            ->select([
                'ph.id',
                'ph.period_month',
                'rr.id as registration_id',
                'rr.room_id',
                'rr.start_date',
                'r.rental_type',
            ])
            ->get();

        foreach ($rows as $row) {
            $expireDate = $this->expireDateForPeriod((string) $row->period_month, $row->start_date ? (string) $row->start_date : null, (string) ($row->rental_type ?? 'monthly'));
            if ($expireDate > $today) {
                continue;
            }

            DB::transaction(function () use ($row, $expireDate): void {
                DB::table('payment_history')
                    ->where('id', $row->id)
                    ->where('payment_status', '<>', 'paid')
                    ->update([
                        'payment_status' => 'cancelled',
                        'payment_method' => null,
                        'paid_at' => null,
                    ]);

                $this->endRegistrationAndFreeRoom((string) $row->registration_id, (string) $row->room_id, $expireDate);
            });
        }
    }

    private function expireOverdueCurrentRegistrations(string $userId, bool $hasPayments): void
    {
        if (! $this->coreTablesAvailable()) {
            return;
        }

        $today = Carbon::today()->toDateString();
        $query = DB::table('room_registrations as rr')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.user_id', $userId)
            ->whereIn('rr.status', ['active', 'approved']);

        if ($hasPayments) {
            $query->leftJoin('payment_history as ph', function ($join): void {
                $join->on('ph.registration_id', '=', 'rr.id')
                    ->whereRaw("ph.period_month = CASE WHEN r.rental_type = 'daily' THEN DATE_FORMAT(COALESCE(rr.start_date, CURDATE()), '%Y-%m-%d') WHEN r.rental_type = 'yearly' THEN DATE_FORMAT(COALESCE(rr.start_date, CURDATE()), '%Y') ELSE DATE_FORMAT(COALESCE(rr.start_date, CURDATE()), '%Y-%m') END");
            })->select([
                'rr.id as registration_id',
                'rr.room_id',
                'rr.start_date',
                'r.price_per_month',
                'r.rental_type',
                'ph.id as payment_id',
                'ph.payment_status',
                'ph.period_month',
            ]);
        } else {
            $query->select([
                'rr.id as registration_id',
                'rr.room_id',
                'rr.start_date',
                'r.price_per_month',
                'r.rental_type',
                DB::raw('NULL as payment_id'),
                DB::raw('NULL as payment_status'),
                DB::raw('NULL as period_month'),
            ]);
        }

        foreach ($query->get() as $row) {
            $rentalType = (string) ($row->rental_type ?? 'monthly');
            $start = $this->validDate($row->start_date ? (string) $row->start_date : null)
                ? Carbon::parse((string) $row->start_date)
                : Carbon::today();
            $period = $row->period_month ?: $this->periodKeyFromDate($start, $rentalType);
            $expireDate = $this->expireDateForPeriod((string) $period, $row->start_date ? (string) $row->start_date : null, $rentalType);

            if ($expireDate > $today || ($row->payment_status ?? '') === 'paid') {
                continue;
            }

            DB::transaction(function () use ($row, $period, $expireDate): void {
                if (! empty($row->payment_id)) {
                    DB::table('payment_history')
                        ->where('id', $row->payment_id)
                        ->where('payment_status', '<>', 'paid')
                        ->update([
                            'payment_status' => 'cancelled',
                            'payment_method' => null,
                            'paid_at' => null,
                        ]);
                } elseif (Schema::hasTable('payment_history')) {
                    DB::table('payment_history')->insert([
                        'registration_id' => $row->registration_id,
                        'amount' => (int) round((float) ($row->price_per_month ?? 0)),
                        'period_month' => $period,
                        'payment_status' => 'cancelled',
                        'payment_method' => null,
                        'created_at' => now(),
                    ]);
                }

                $this->endRegistrationAndFreeRoom((string) $row->registration_id, (string) $row->room_id, $expireDate);
            });
        }
    }

    private function cancelGeneratedBill(string $userId, string $registrationId, string $period): string
    {
        $generated = DB::table('room_registrations as rr')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.id', $registrationId)
            ->where('rr.user_id', $userId)
            ->whereIn('rr.status', ['active', 'approved'])
            ->select(['rr.id as registration_id', 'rr.room_id', 'r.price_per_month'])
            ->first();

        if (! $generated) {
            return 'Order sudah dibatalkan.';
        }

        $activeUntil = $this->getActiveUntil($userId);
        if ($activeUntil !== null && $activeUntil >= Carbon::today()->toDateString()) {
            DB::transaction(function () use ($generated, $period, $activeUntil): void {
                DB::table('payment_history')->insert([
                    'registration_id' => $generated->registration_id,
                    'amount' => (int) round((float) ($generated->price_per_month ?? 0)),
                    'period_month' => $period,
                    'payment_status' => 'cancelled',
                    'payment_method' => null,
                    'created_at' => now(),
                ]);

                DB::table('room_registrations')
                    ->where('id', $generated->registration_id)
                    ->whereIn('status', ['active', 'approved'])
                    ->where(function ($query) use ($activeUntil): void {
                        $query->whereNull('end_date')->orWhere('end_date', '>', $activeUntil);
                    })
                    ->update(['end_date' => $activeUntil, 'updated_at' => now()]);
            });

            return 'Sewa tidak akan diperpanjang. Masa aktif tetap sampai ' . $activeUntil . '.';
        }

        DB::transaction(function () use ($generated, $period): void {
            DB::table('payment_history')->insert([
                'registration_id' => $generated->registration_id,
                'amount' => (int) round((float) ($generated->price_per_month ?? 0)),
                'period_month' => $period,
                'payment_status' => 'cancelled',
                'payment_method' => null,
                'created_at' => now(),
            ]);

            $this->endRegistrationAndFreeRoom((string) $generated->registration_id, (string) $generated->room_id, Carbon::today()->toDateString());
        });

        return 'Order berhasil dibatalkan.';
    }

    private function resolveBillingIdForPayment(string $requestedOrderId, string $userId, int $amount): string
    {
        if (preg_match('/^generated-(.+)-(\d{4}(?:-\d{2})?(?:-\d{2})?)$/', $requestedOrderId, $matches)) {
            $registrationId = $matches[1];
            $period = $matches[2];

            $registration = DB::table('room_registrations')
                ->where('id', $registrationId)
                ->where('user_id', $userId)
                ->whereIn('status', ['active', 'approved'])
                ->first();

            if (! $registration) {
                throw new RuntimeException('Registrasi kamar tidak aktif atau tidak ditemukan', 404);
            }

            $existing = DB::table('payment_history')
                ->where('registration_id', $registrationId)
                ->where('period_month', $period)
                ->orderByDesc('created_at')
                ->first();

            if ($existing) {
                if (($existing->payment_status ?? '') === 'paid') {
                    throw new RuntimeException('Tagihan sudah dibayar', 400);
                }
                if (($existing->payment_status ?? '') === 'cancelled') {
                    throw new RuntimeException('Tagihan sudah dibatalkan', 400);
                }

                return (string) $existing->id;
            }

            return (string) DB::table('payment_history')->insertGetId([
                'registration_id' => $registrationId,
                'amount' => $amount,
                'period_month' => $period,
                'payment_status' => 'unpaid',
                'payment_method' => 'MIDTRANS',
                'created_at' => now(),
            ]);
        }

        $billingId = preg_replace('/[^A-Za-z0-9\-_]/', '-', $requestedOrderId) ?: '';
        if ($billingId === '') {
            throw new RuntimeException('order_id tidak valid', 400);
        }

        $existing = DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->where('ph.id', $billingId)
            ->where('rr.user_id', $userId)
            ->whereIn('rr.status', ['active', 'approved'])
            ->select(['ph.payment_status', 'ph.payment_method'])
            ->first();

        if (! $existing) {
            throw new RuntimeException('Tagihan tidak ditemukan', 404);
        }
        if (($existing->payment_status ?? '') === 'paid') {
            throw new RuntimeException('Tagihan sudah dibayar', 400);
        }
        if (($existing->payment_status ?? '') === 'cancelled') {
            throw new RuntimeException('Tagihan sudah dibatalkan', 400);
        }

        DB::table('payment_history')
            ->where('id', $billingId)
            ->whereNotIn('payment_status', ['paid', 'cancelled'])
            ->update(['payment_status' => 'unpaid', 'payment_method' => 'MIDTRANS']);

        return $billingId;
    }

    private function billingIdFromMidtransOrderId(string $midtransOrderId): string
    {
        if (! str_starts_with($midtransOrderId, 'PAY-')) {
            return $midtransOrderId;
        }

        $raw = substr($midtransOrderId, 4);
        $lastDashPosition = strrpos($raw, '-');

        return $lastDashPosition === false ? $raw : substr($raw, 0, $lastDashPosition);
    }

    /**
     * @return array<int, string>
     */
    private function billingEnabledPayments(string $paymentMethod): array
    {
        $normalized = strtolower($paymentMethod);
        if (str_contains($normalized, 'shopeepay')) {
            return ['shopeepay', 'qris'];
        }
        if (str_contains($normalized, 'bca') || str_contains($normalized, 'mandiri') || str_contains($normalized, 'virtual account') || str_contains($normalized, 'bank')) {
            return ['bank_transfer'];
        }
        if (str_contains($normalized, 'qris') || str_contains($normalized, 'gopay') || str_contains($normalized, 'ovo') || str_contains($normalized, 'dana')) {
            return ['gopay', 'qris'];
        }
        if (str_contains($normalized, 'credit') || str_contains($normalized, 'debit') || str_contains($normalized, 'kartu')) {
            return ['credit_card'];
        }

        throw new RuntimeException('Payment method tidak didukung: ' . $paymentMethod, 400);
    }

    /**
     * @param  array<string, mixed>  $transactionParams
     * @return array<string, mixed>
     */
    private function createMidtransTransaction(array $transactionParams): array
    {
        $serverKey = config('midtrans.server_key');
        if (trim((string) $serverKey) === '') {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi', 500);
        }

        $endpoint = config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($endpoint, $transactionParams);

        if (! $response->successful()) {
            $message = $response->json('message') ?? $response->body();
            throw new RuntimeException('Gagal membuat transaksi Midtrans: ' . $message, 500);
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload['redirect_url'])) {
            throw new RuntimeException('Response Midtrans tidak valid', 500);
        }

        return $payload;
    }

    private function validCustomerName(string $name, string $fallback): string
    {
        $name = trim($name);
        if ($name !== '') {
            return $name;
        }

        $fallback = trim($fallback);

        return $fallback !== '' ? $fallback : 'User';
    }

    private function validCustomerEmail(string $email, string $userId): string
    {
        $email = trim($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        $safeId = preg_replace('/[^A-Za-z0-9]/', '', $userId) ?: 'guest';

        return 'user-' . strtolower($safeId) . '@example.com';
    }

    /**
     * @return array<string, mixed>
     */
    private function getMidtransTransactionStatus(string $midtransOrderId): array
    {
        $serverKey = config('midtrans.server_key');
        if (trim((string) $serverKey) === '') {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi', 500);
        }

        $endpoint = config('midtrans.is_production')
            ? 'https://api.midtrans.com/v2/' . rawurlencode($midtransOrderId) . '/status'
            : 'https://api.sandbox.midtrans.com/v2/' . rawurlencode($midtransOrderId) . '/status';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(30)
            ->get($endpoint);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengambil status Midtrans', 500);
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Respons status Midtrans tidak valid', 500);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function midtransConfig(): array
    {
        return [
            'merchant_id' => config('midtrans.merchant_id'),
            'client_key' => config('midtrans.client_key'),
            'is_production' => config('midtrans.is_production'),
            'is_sanitized' => config('midtrans.is_sanitized'),
            'is_3ds' => config('midtrans.is_3ds'),
        ];
    }

    private function endRegistrationAndFreeRoom(string $registrationId, string $roomId, string $endDate): void
    {
        DB::table('room_registrations')
            ->where('id', $registrationId)
            ->whereIn('status', ['active', 'approved'])
            ->update([
                'status' => 'cancelled',
                'end_date' => $endDate,
                'updated_at' => now(),
            ]);

        $hasBlockingRegistration = DB::table('room_registrations')
            ->where('room_id', $roomId)
            ->whereIn('status', ['active', 'approved', 'pending'])
            ->where('id', '<>', $registrationId)
            ->exists();

        if (! $hasBlockingRegistration) {
            DB::table('kos_rooms')
                ->where('id', $roomId)
                ->update(['status' => 'available']);
        }
    }

    private function validDate(?string $date): bool
    {
        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1;
    }

    private function ensurePaymentTables(): void
    {
        if (! $this->allBillingTablesAvailable()) {
            throw new RuntimeException('Data tagihan belum tersedia', 404);
        }
    }

    private function coreTablesAvailable(): bool
    {
        foreach (['room_registrations', 'kos_rooms', 'kos_listings'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function allBillingTablesAvailable(): bool
    {
        foreach (['payment_history', 'room_registrations', 'users', 'kos_rooms', 'kos_listings'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }
}

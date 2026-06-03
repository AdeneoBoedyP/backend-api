<?php

namespace App\Services;

use App\Exceptions\ProfileApiException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProfileService
{
    /**
     * @return array<string, mixed>
     */
    public function profile(User $user): array
    {
        $this->activatePaidRegistrations($user);

        $currentRent = $this->currentRegistration($user);

        return [
            'id' => $user->id,
            'email' => $user->email,
            'display_name' => $user->display_name,
            'phone' => $user->phone,
            'address' => $user->address,
            'latitude' => $user->latitude === null ? null : (float) $user->latitude,
            'longitude' => $user->longitude === null ? null : (float) $user->longitude,
            'role' => $user->role,
            'photo_url' => $user->photo_url,
            'kos_name' => $currentRent?->kos_name,
            'kos_access_code' => $currentRent?->access_code,
            'room_number' => $currentRent?->room_number,
            'room_type' => $currentRent?->room_type,
            'active_until' => $this->activeUntil($user),
            'active_rent_history' => $this->activeRentHistory($user),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateProfile(User $user, array $data): array
    {
        $user->forceFill([
            'display_name' => $data['display_name'],
            'phone' => $this->nullableString($data['phone'] ?? null),
            'address' => $this->nullableString($data['address'] ?? null),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'photo_url' => $this->nullableString($data['photo_url'] ?? null),
        ])->save();

        return $this->profile($user->fresh());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function connectKos(User $user, array $data): array
    {
        $this->ensureKosTables();

        $accessCode = Str::upper(trim((string) ($data['access_code'] ?? $data['accessCode'] ?? '')));
        $roomNumber = Str::upper(trim((string) ($data['room_number'] ?? $data['roomNumber'] ?? '')));
        $confirmStopPreviousRent = (bool) (
            $data['confirm_stop_previous_rent']
            ?? $data['confirmStopPreviousRent']
            ?? false
        );

        $targetRoom = DB::table('kos_listings as k')
            ->join('kos_rooms as r', 'r.kos_id', '=', 'k.id')
            ->whereRaw('UPPER(k.access_code) = ?', [$accessCode])
            ->whereRaw('UPPER(r.room_number) = ?', [$roomNumber])
            ->select('k.id as kos_id', 'r.id as room_id')
            ->first();

        if (! $targetRoom) {
            throw new ProfileApiException('Kode kos atau kode kamar tidak ditemukan / kamar tidak tersedia', 404);
        }

        $currentRegistration = $this->currentRegistration($user);
        if (
            $currentRegistration &&
            Str::upper((string) $currentRegistration->access_code) === $accessCode &&
            Str::upper((string) $currentRegistration->room_number) === $roomNumber
        ) {
            return $this->profile($user);
        }

        if ($this->roomHeldByOtherUser((string) $targetRoom->room_id, $user)) {
            throw new ProfileApiException('Kamar masih memiliki masa sewa aktif atau pengajuan dari penghuni lain', 409);
        }

        $currentActiveUntil = $this->activeUntil($user);
        if (
            $currentRegistration &&
            in_array($currentRegistration->status, ['active', 'approved'], true) &&
            ! $confirmStopPreviousRent
        ) {
            throw new ProfileApiException(
                'Konfirmasi bahwa sewa kamar sebelumnya tidak akan diperpanjang diperlukan',
                409,
                [
                    'requires_stop_previous_rent_confirmation' => true,
                    'active_until' => $currentActiveUntil,
                ],
            );
        }

        DB::transaction(function () use ($user, $targetRoom, $currentRegistration, $currentActiveUntil): void {
            if ($currentRegistration && in_array($currentRegistration->status, ['active', 'approved'], true)) {
                $this->cancelOpenBills((string) $currentRegistration->id);

                DB::table('room_registrations')
                    ->where('id', $currentRegistration->id)
                    ->update([
                        'end_date' => $currentActiveUntil ?: now()->toDateString(),
                        'updated_at' => now(),
                    ]);
            }

            $existing = DB::table('room_registrations')
                ->where('user_id', $user->id)
                ->whereIn('status', ['pending'])
                ->orderByDesc('registered_at')
                ->first();

            if ($existing) {
                DB::table('room_registrations')
                    ->where('id', $existing->id)
                    ->update([
                        'kos_id' => $targetRoom->kos_id,
                        'room_id' => $targetRoom->room_id,
                        'status' => 'pending',
                        'start_date' => null,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('room_registrations')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'room_id' => $targetRoom->room_id,
                    'kos_id' => $targetRoom->kos_id,
                    'status' => 'pending',
                    'start_date' => null,
                    'registered_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('kos_rooms')
                ->where('id', $targetRoom->room_id)
                ->update([
                    'status' => 'occupied',
                    'updated_at' => now(),
                ]);
        });

        return $this->profile($user->fresh());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function changePassword(User $user, array $data): void
    {
        if (! Hash::check((string) $data['current_password'], $user->password)) {
            throw new ProfileApiException('Kata sandi saat ini tidak sesuai', 422);
        }

        $user->forceFill([
            'password' => Hash::make((string) $data['new_password']),
        ])->save();
    }

    private function ensureKosTables(): void
    {
        foreach (['kos_listings', 'kos_rooms', 'room_registrations'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new ProfileApiException('Tabel kos/kamar belum tersedia', 500);
            }
        }
    }

    private function currentRegistration(User $user): ?object
    {
        if (! $this->hasKosTables()) {
            return null;
        }

        return DB::table('room_registrations as rr')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.user_id', $user->id)
            ->whereIn('rr.status', ['active', 'approved', 'pending'])
            ->orderByRaw("CASE WHEN rr.status IN ('active', 'approved') THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN rr.end_date IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('rr.registered_at')
            ->select([
                'rr.id',
                'rr.room_id',
                'rr.kos_id',
                'rr.status',
                'rr.start_date',
                'rr.end_date',
                'k.title as kos_name',
                'k.access_code',
                'r.room_number',
                'r.room_type',
                'r.rental_type',
            ])
            ->first();
    }

    private function activeUntil(User $user): ?string
    {
        if (! $this->hasKosTables() || ! Schema::hasTable('payment_history')) {
            return null;
        }

        $row = DB::table('room_registrations as rr')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->join('payment_history as ph', function ($join): void {
                $join->on('ph.registration_id', '=', 'rr.id')
                    ->where('ph.payment_status', '=', 'paid');
            })
            ->where('rr.user_id', $user->id)
            ->whereIn('rr.status', ['active', 'approved'])
            ->groupBy('rr.id', 'rr.start_date', 'r.rental_type')
            ->orderByRaw('CASE WHEN rr.end_date IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('rr.registered_at')
            ->selectRaw('rr.id, rr.start_date, r.rental_type, COUNT(ph.id) as paid_periods')
            ->first();

        if (! $row || (int) $row->paid_periods <= 0) {
            return null;
        }

        return $this->addRentalPeriods($row->start_date, $row->rental_type, (int) $row->paid_periods);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function activeRentHistory(User $user): array
    {
        if (! $this->hasKosTables()) {
            return [];
        }

        $query = DB::table('room_registrations as rr')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.user_id', $user->id)
            ->whereIn('rr.status', ['active', 'approved', 'pending', 'cancelled'])
            ->groupBy([
                'rr.id',
                'rr.start_date',
                'rr.end_date',
                'rr.registered_at',
                'rr.status',
                'k.title',
                'k.access_code',
                'r.room_number',
                'r.room_type',
                'r.rental_type',
            ])
            ->orderByDesc('rr.registered_at')
            ->limit(10);

        if (Schema::hasTable('payment_history')) {
            $query->leftJoin('payment_history as ph', function ($join): void {
                $join->on('ph.registration_id', '=', 'rr.id')
                    ->where('ph.payment_status', '=', 'paid');
            })->selectRaw('
                rr.id as registration_id,
                rr.start_date,
                rr.end_date,
                rr.status,
                k.title as kos_name,
                k.access_code,
                r.room_number,
                r.room_type,
                r.rental_type,
                COUNT(ph.id) as paid_periods
            ');
        } else {
            $query->selectRaw('
                rr.id as registration_id,
                rr.start_date,
                rr.end_date,
                rr.status,
                k.title as kos_name,
                k.access_code,
                r.room_number,
                r.room_type,
                r.rental_type,
                0 as paid_periods
            ');
        }

        return $query->get()
            ->map(function (object $row): array {
                $paidPeriods = (int) $row->paid_periods;
                $activeUntil = $paidPeriods > 0
                    ? $this->addRentalPeriods($row->start_date, $row->rental_type, $paidPeriods)
                    : null;

                return [
                    'registration_id' => $row->registration_id,
                    'kos_name' => $row->kos_name,
                    'kos_access_code' => $row->access_code,
                    'room_number' => $row->room_number,
                    'room_type' => $row->room_type,
                    'rental_type' => $row->rental_type,
                    'start_date' => $row->start_date,
                    'end_date' => $row->end_date,
                    'active_until' => $activeUntil,
                    'paid_periods' => $paidPeriods,
                    'status' => $row->status,
                ];
            })
            ->values()
            ->all();
    }

    private function roomHeldByOtherUser(string $roomId, User $user): bool
    {
        if (! Schema::hasTable('room_registrations')) {
            return false;
        }

        return DB::table('room_registrations')
            ->where('room_id', $roomId)
            ->where('user_id', '<>', $user->id)
            ->whereIn('status', ['active', 'approved', 'pending'])
            ->exists();
    }

    private function cancelOpenBills(string $registrationId): void
    {
        if (! Schema::hasTable('payment_history')) {
            return;
        }

        DB::table('payment_history')
            ->where('registration_id', $registrationId)
            ->whereNotIn('payment_status', ['paid', 'cancelled'])
            ->update([
                'payment_status' => 'cancelled',
                'payment_method' => null,
                'paid_at' => null,
            ]);
    }

    private function addRentalPeriods(?string $startDate, ?string $rentalType, int $periods): string
    {
        $date = $startDate ? Carbon::parse($startDate) : now();

        return match ($rentalType) {
            'daily' => $date->addDays($periods)->toDateString(),
            'yearly' => $date->addYears($periods)->toDateString(),
            default => $date->addMonths($periods)->toDateString(),
        };
    }

    private function hasKosTables(): bool
    {
        return Schema::hasTable('kos_listings')
            && Schema::hasTable('kos_rooms')
            && Schema::hasTable('room_registrations');
    }

    private function activatePaidRegistrations(User $user): void
    {
        if (! $this->hasKosTables() || ! Schema::hasTable('payment_history')) {
            return;
        }

        $rows = DB::table('room_registrations as rr')
            ->join('payment_history as ph', 'ph.registration_id', '=', 'rr.id')
            ->where('rr.user_id', $user->id)
            ->whereIn('rr.status', ['pending', 'approved'])
            ->where('ph.payment_status', 'paid')
            ->select(['rr.id', 'rr.room_id'])
            ->distinct()
            ->get();

        foreach ($rows as $row) {
            DB::transaction(function () use ($row): void {
                DB::table('room_registrations')
                    ->where('id', $row->id)
                    ->update([
                        'status' => 'active',
                        'start_date' => DB::raw('COALESCE(start_date, CURDATE())'),
                        'end_date' => null,
                        'updated_at' => now(),
                    ]);

                DB::table('kos_rooms')
                    ->where('id', $row->room_id)
                    ->update([
                        'status' => 'occupied',
                        'updated_at' => now(),
                    ]);
            });
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}

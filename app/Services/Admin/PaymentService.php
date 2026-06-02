<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use stdClass;

class PaymentService
{
    public function paginatePayments(): LengthAwarePaginator
    {
        $search = request('search');

        return DB::table('payment_history')
            ->join('room_registrations', 'room_registrations.id', '=', 'payment_history.registration_id')
            ->join('users', 'users.id', '=', 'room_registrations.user_id')
            ->join('kos_rooms', 'kos_rooms.id', '=', 'room_registrations.room_id')
            ->join('kos_listings', 'kos_listings.id', '=', 'room_registrations.kos_id')
            ->select([
                'payment_history.id',
                'payment_history.amount',
                'payment_history.period_month',
                'payment_history.payment_status',
                'payment_history.payment_method',
                'payment_history.paid_at',
                'users.display_name as tenant_name',
                'kos_listings.title as kos_name',
                'kos_rooms.room_number',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('users.display_name', 'like', "%{$search}%")
                        ->orWhere('kos_listings.title', 'like', "%{$search}%")
                        ->orWhere('payment_history.period_month', 'like', "%{$search}%");
                });
            })
            ->latest('payment_history.created_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function getPayment(int $id): stdClass
    {
        return DB::table('payment_history')
            ->join('room_registrations', 'room_registrations.id', '=', 'payment_history.registration_id')
            ->join('users', 'users.id', '=', 'room_registrations.user_id')
            ->join('kos_rooms', 'kos_rooms.id', '=', 'room_registrations.room_id')
            ->join('kos_listings', 'kos_listings.id', '=', 'room_registrations.kos_id')
            ->select([
                'payment_history.id',
                'payment_history.amount',
                'payment_history.period_month',
                'payment_history.payment_status',
                'payment_history.payment_method',
                'payment_history.proof_url',
                'payment_history.paid_at',
                'payment_history.created_at',
                'users.display_name',
                'users.email',
                'users.phone',
                'kos_listings.title as kos_name',
                'kos_rooms.room_number',
            ])
            ->where('payment_history.id', $id)
            ->firstOrFail();
    }
}

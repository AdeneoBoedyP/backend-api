<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use stdClass;

class NotificationService
{
    public function paginateNotifications(): LengthAwarePaginator
    {
        $search = request('search');

        return DB::table('app_notifications')
            ->join('users', 'users.id', '=', 'app_notifications.user_id')
            ->select([
                'app_notifications.id',
                'app_notifications.title',
                'app_notifications.read_at',
                'app_notifications.created_at',
                'users.display_name',
                'users.email',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('app_notifications.title', 'like', "%{$search}%")
                        ->orWhere('users.display_name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%");
                });
            })
            ->latest('app_notifications.created_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function getNotification(int $id): stdClass
    {
        return DB::table('app_notifications')
            ->join('users', 'users.id', '=', 'app_notifications.user_id')
            ->select([
                'app_notifications.id',
                'app_notifications.title',
                'app_notifications.message',
                'app_notifications.read_at',
                'app_notifications.created_at',
                'users.display_name',
                'users.email',
                'users.phone',
            ])
            ->where('app_notifications.id', $id)
            ->firstOrFail();
    }

    public function getStatistics(): array
    {
        $totalNotifications = DB::table('app_notifications')->count();
        $totalRead = DB::table('app_notifications')->whereNotNull('read_at')->count();
        $totalUnread = DB::table('app_notifications')->whereNull('read_at')->count();

        return [
            'totalNotifications' => $totalNotifications,
            'totalRead' => $totalRead,
            'totalUnread' => $totalUnread,
        ];
    }
}

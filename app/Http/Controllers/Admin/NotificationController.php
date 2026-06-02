<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\NotificationService;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private NotificationService $notificationService
    ) {
    }

    public function index(): View
    {
        return view('admin.notifications.index', [
            'notifications' => $this->notificationService->paginateNotifications(),
            'statistics' => $this->notificationService->getStatistics(),
            'search' => request('search'),
        ]);
    }

    public function show(int $id): View
    {
        return view('admin.notifications.show', [
            'notification' => $this->notificationService->getNotification($id),
        ]);
    }
}

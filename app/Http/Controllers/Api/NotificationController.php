<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $notifications = collect($this->notificationService->notifications($request->user()))
            ->map(fn (array $notification): array => (new NotificationResource($notification))->resolve($request))
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi user berhasil dimuat',
            'data' => $notifications,
        ]);
    }

    public function read(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string'],
        ]);

        $updated = $this->notificationService->markRead(
            $request->user(),
            (string) $validated['id'],
        );

        return response()->json([
            'success' => true,
            'message' => $updated > 0
                ? 'Notifikasi ditandai sudah dibaca'
                : 'Notifikasi tidak ditemukan atau sudah dibaca',
            'data' => [
                'updated' => $updated,
            ],
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $updated = $this->notificationService->markAllRead($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca',
            'data' => [
                'updated' => $updated,
            ],
        ]);
    }
}

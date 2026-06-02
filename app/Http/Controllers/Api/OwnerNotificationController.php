<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Services\OwnerContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OwnerNotificationController extends Controller
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $this->ownerContext->requireOwner($user);

            $notifications = collect($this->notificationService->notifications($user))
                ->map(fn (array $notification): array => $this->notificationPayload($notification))
                ->all();

            return response()->json([
                'success' => true,
                'message' => 'Notifikasi owner berhasil dimuat',
                'data' => $notifications,
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function read(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $this->ownerContext->requireOwner($user);

            $validated = $request->validate([
                'id' => ['required', 'string'],
            ]);

            $updated = $this->notificationService->markRead(
                $user,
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
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function readAll(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $this->ownerContext->requireOwner($user);

            $updated = $this->notificationService->markAllRead($user);

            return response()->json([
                'success' => true,
                'message' => 'Semua notifikasi ditandai sudah dibaca',
                'data' => [
                    'updated' => $updated,
                ],
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    private function error(Throwable $exception): JsonResponse
    {
        $status = 500;
        if ($exception instanceof RuntimeException) {
            $code = $exception->getCode();
            if (is_numeric($code) && (int) $code >= 400) {
                $status = (int) $code;
            }
        }

        return response()->json([
            'success' => false,
            'message' => $exception->getMessage(),
            'data' => [],
        ], $status);
    }

    /**
     * @param  array<string, mixed>  $notification
     * @return array<string, mixed>
     */
    private function notificationPayload(array $notification): array
    {
        return [
            'id' => $notification['id'] ?? '',
            'title' => $notification['title'] ?? '',
            'message' => $notification['message'] ?? '',
            'type' => $notification['type'] ?? 'general',
            'status' => $notification['status'] ?? 'baru',
            'createdAt' => $notification['created_at'] ?? null,
            'actionUrl' => $notification['action_url'] ?? null,
            'hasAction' => $notification['has_action'] ?? false,
            'actionButtonText' => $notification['action_button_text'] ?? null,
        ];
    }
}

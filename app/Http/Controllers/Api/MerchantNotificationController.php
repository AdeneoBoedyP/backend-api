<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MerchantNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class MerchantNotificationController extends Controller
{
    public function __construct(
        private readonly MerchantNotificationService $merchantNotificationService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi merchant berhasil dimuat',
                'data' => $this->merchantNotificationService->notifications($request->user()),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function read(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'id' => ['required', 'string'],
            ]);

            $updated = $this->merchantNotificationService->markRead(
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
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function readAll(Request $request): JsonResponse
    {
        try {
            if (! Schema::hasTable('app_notifications')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Notifikasi belum tersedia',
                    'data' => [
                        'updated' => 0,
                    ],
                ]);
            }

            $updated = $this->merchantNotificationService->markAllRead($request->user());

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
}

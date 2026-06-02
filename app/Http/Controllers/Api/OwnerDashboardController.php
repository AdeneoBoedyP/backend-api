<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OwnerDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OwnerDashboardController extends Controller
{
    public function __construct(
        private readonly OwnerDashboardService $ownerDashboardService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Dashboard owner berhasil dimuat',
                'data' => $this->ownerDashboardService->dashboard($request->user()),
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

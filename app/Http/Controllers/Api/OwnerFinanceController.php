<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OwnerFinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OwnerFinanceController extends Controller
{
    public function __construct(
        private readonly OwnerFinanceService $ownerFinanceService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Ringkasan keuangan owner berhasil dimuat',
                'data' => $this->ownerFinanceService->finance($request->user(), $request->all()),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function confirm(Request $request, string $payment): JsonResponse
    {
        try {
            $paymentId = (int) $payment;
            if ($paymentId <= 0) {
                throw new RuntimeException('ID pembayaran tidak valid', 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil dikonfirmasi',
                'data' => $this->ownerFinanceService->confirmPayment(
                    $request->user(),
                    $paymentId,
                ),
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

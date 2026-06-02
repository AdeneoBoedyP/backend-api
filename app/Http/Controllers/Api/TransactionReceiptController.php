<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserMerchantInteractionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class TransactionReceiptController extends Controller
{
    public function __construct(private readonly UserMerchantInteractionService $service)
    {
    }

    public function show(Request $request): JsonResponse
    {
        try {
            $orderId = (int) $request->query('orderId', 0);
            if ($orderId <= 0) {
                throw new RuntimeException('orderId wajib diisi', 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data struk berhasil dimuat',
                'data' => $this->service->receipt($request->user(), $orderId, false),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $orderId = (int) ($request->input('orderId') ?? $request->input('order_id') ?? 0);
            if ($orderId <= 0) {
                throw new RuntimeException('orderId wajib diisi', 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Struk siap diunduh',
                'data' => $this->service->receipt($request->user(), $orderId, true),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    private function error(Throwable $exception): JsonResponse
    {
        $status = 500;
        if ($exception instanceof RuntimeException && (int) $exception->getCode() >= 400) {
            $status = (int) $exception->getCode();
        }

        return response()->json([
            'success' => false,
            'message' => $exception->getMessage(),
            'data' => [],
        ], $status);
    }
}

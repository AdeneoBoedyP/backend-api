<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class UserBillingController extends Controller
{
    public function __construct(private readonly UserBillingService $userBillingService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            return $this->success(
                'Tagihan berhasil dimuat',
                $this->userBillingService->billings($request->user()),
            );
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function update(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'id' => 'required|string',
                'action' => 'required|string',
                'keep_due_date_if_paid' => 'nullable|boolean',
                'paid_until' => 'nullable|string',
            ]);

            if (($data['action'] ?? '') !== 'cancel_order') {
                throw new RuntimeException('Unsupported action', 400);
            }

            $message = $this->userBillingService->cancel($request->user(), $data);

            return $this->success($message, true);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    private function success(string $message, mixed $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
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

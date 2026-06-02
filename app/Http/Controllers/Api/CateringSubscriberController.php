<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CateringSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class CateringSubscriberController extends Controller
{
    public function __construct(private readonly CateringSubscriptionService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Data pelanggan catering berhasil dimuat',
                'data' => $this->service->subscriptions(
                    $request->user(),
                    (string) $request->query('status', 'all'),
                ),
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

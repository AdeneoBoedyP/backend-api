<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MerchantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class MerchantController extends Controller
{
    public function __construct(private readonly MerchantService $merchantService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Merchant berhasil dimuat',
                'data' => $this->merchantService->merchants(
                    (string) $request->query('type', 'laundry'),
                    $request->query('id') !== null ? (string) $request->query('id') : null,
                    $request->query('lat') !== null ? (float) $request->query('lat') : null,
                    $request->query('lng') !== null ? (float) $request->query('lng') : null,
                ),
            ]);
        } catch (Throwable $exception) {
            $status = $exception instanceof RuntimeException && $exception->getCode() >= 400
                ? $exception->getCode()
                : 500;

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => $request->query('id') === null ? [] : null,
            ], $status);
        }
    }
}

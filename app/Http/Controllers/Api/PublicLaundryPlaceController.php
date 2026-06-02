<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PublicLaundryPlaceService;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

class PublicLaundryPlaceController extends Controller
{
    public function __construct(private readonly PublicLaundryPlaceService $service)
    {
    }

    public function index(): JsonResponse
    {
        try {
            $data = $this->service->places();

            return response()->json([
                'success' => true,
                'data' => $data,
                'total' => count($data),
            ]);
        } catch (Throwable $exception) {
            $status = $exception instanceof RuntimeException && (int) $exception->getCode() >= 400
                ? (int) $exception->getCode()
                : 500;

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $status);
        }
    }
}

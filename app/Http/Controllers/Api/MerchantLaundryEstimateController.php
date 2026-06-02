<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MerchantLaundryEstimateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class MerchantLaundryEstimateController extends Controller
{
    public function __construct(
        private readonly MerchantLaundryEstimateService $merchantLaundryEstimateService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Estimasi layanan dimuat',
                'data' => $this->merchantLaundryEstimateService->estimates($request->user()),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Estimasi layanan ditambahkan',
                'data' => $this->merchantLaundryEstimateService->createEstimate(
                    $request->user(),
                    $request->all(),
                ),
            ], 201);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Estimasi diperbarui',
                'data' => $this->merchantLaundryEstimateService->updateEstimate(
                    $request->user(),
                    $id,
                    $request->all(),
                ),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Estimasi dinonaktifkan',
                'data' => $this->merchantLaundryEstimateService->deleteEstimate(
                    $request->user(),
                    $id,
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

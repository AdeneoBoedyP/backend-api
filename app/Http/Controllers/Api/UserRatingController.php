<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserMerchantInteractionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class UserRatingController extends Controller
{
    public function __construct(private readonly UserMerchantInteractionService $service)
    {
    }

    public function show(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Data ulasan berhasil dimuat',
                'data' => $this->service->reviewState(
                    $request->user(),
                    (string) $request->query('type', ''),
                    (string) $request->query('merchantId', ''),
                ),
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
                'message' => 'Ulasan berhasil dikirim',
                'data' => $this->service->createReview($request->user(), $request->all()),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function update(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Ulasan berhasil diperbarui',
                'data' => $this->service->updateReview($request->user(), $request->all()),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function destroy(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Ulasan berhasil dihapus',
                'data' => $this->service->deleteReview($request->user(), $request->all() + $request->query()),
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

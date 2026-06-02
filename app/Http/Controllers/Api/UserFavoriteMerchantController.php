<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserMerchantInteractionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class UserFavoriteMerchantController extends Controller
{
    public function __construct(private readonly UserMerchantInteractionService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Favorite berhasil dimuat',
                'data' => $this->service->favoritePayload($request->user()),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $data = $this->service->toggleFavorite($request->user(), $request->all());

            return response()->json([
                'success' => true,
                'message' => $data['favorite'] ? 'Disimpan ke favorite' : 'Dihapus dari favorite',
                'data' => $data,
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
                'message' => 'Dihapus dari favorite',
                'data' => $this->service->toggleFavorite($request->user(), $request->all() + $request->query(), true),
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

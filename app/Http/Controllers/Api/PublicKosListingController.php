<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PublicKosListingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class PublicKosListingController extends Controller
{
    public function __construct(
        private readonly PublicKosListingService $publicKosListingService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $items = $this->publicKosListingService->listings($request->query());

            return response()->json([
                'success' => true,
                'message' => 'Berhasil',
                'data' => $items,
                'total' => count($items),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Berhasil',
                'data' => $this->publicKosListingService->listing($id),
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

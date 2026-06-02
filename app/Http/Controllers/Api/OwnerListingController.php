<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OwnerListingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OwnerListingController extends Controller
{
    public function __construct(
        private readonly OwnerListingService $ownerListingService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $items = $this->ownerListingService->listings($request->user());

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

    public function show(Request $request, string $id): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Berhasil',
                'data' => $this->ownerListingService->listing($request->user(), $id),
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
                'message' => 'Kos berhasil ditambahkan',
                'data' => $this->ownerListingService->createListing(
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
                'message' => 'Kos berhasil diperbarui',
                'data' => $this->ownerListingService->updateListing(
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
                'message' => 'Kos berhasil dihapus',
                'data' => $this->ownerListingService->deleteListing($request->user(), $id),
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

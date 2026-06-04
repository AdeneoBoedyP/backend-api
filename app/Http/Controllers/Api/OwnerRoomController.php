<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OwnerRoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OwnerRoomController extends Controller
{
    public function __construct(
        private readonly OwnerRoomService $ownerRoomService,
    ) {
    }

    public function facilities(): JsonResponse
    {
        try {
            $items = $this->ownerRoomService->facilities();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil',
                'data' => $items,
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $kosId = $request->query('kos_id');
            if (! $kosId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter kos_id wajib diisi',
                    'data' => [],
                ], 400);
            }

            $status = $request->query('status');
            $items = $this->ownerRoomService->rooms($request->user(), $kosId, $status);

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
            $history = $request->query('history');
            if ($history === 'tenants') {
                return response()->json([
                    'success' => true,
                    'message' => 'Berhasil',
                    'data' => $this->ownerRoomService->tenantHistory($request->user(), $id),
                ]);
            }
            if ($history === 'payments') {
                return response()->json([
                    'success' => true,
                    'message' => 'Berhasil',
                    'data' => $this->ownerRoomService->paymentHistory($request->user(), $id),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil',
                'data' => $this->ownerRoomService->room($request->user(), $id),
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
                'message' => 'Kamar berhasil ditambahkan',
                'data' => $this->ownerRoomService->createRoom(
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
                'message' => 'Kamar berhasil diperbarui',
                'data' => $this->ownerRoomService->updateRoom(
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
                'message' => 'Kamar berhasil dihapus',
                'data' => $this->ownerRoomService->deleteRoom($request->user(), $id),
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

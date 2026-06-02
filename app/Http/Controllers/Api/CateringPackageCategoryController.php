<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CateringPackageCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class CateringPackageCategoryController extends Controller
{
    public function __construct(private readonly CateringPackageCategoryService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Kategori paket berhasil dimuat',
                'data' => $this->service->categories($request->user()),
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
                'message' => 'Kategori berhasil ditambahkan',
                'data' => $this->service->create($request->user(), $request->all()),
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
                'message' => 'Kategori berhasil diperbarui',
                'data' => $this->service->update($request->user(), $request->all()),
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
                'message' => 'Kategori dinonaktifkan',
                'data' => $this->service->delete(
                    $request->user(),
                    (string) $request->query('id', $request->input('id', '')),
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

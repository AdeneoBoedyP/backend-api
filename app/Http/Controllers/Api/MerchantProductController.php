<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MerchantProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class MerchantProductController extends Controller
{
    public function __construct(private readonly MerchantProductService $merchantProductService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $includeInactive = filter_var($request->query('includeInactive'), FILTER_VALIDATE_BOOLEAN);

            return response()->json([
                'success' => true,
                'message' => 'Produk merchant berhasil dimuat',
                'data' => $this->merchantProductService->products(
                    $request->user(),
                    $includeInactive,
                ),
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
                'message' => 'Produk berhasil dimuat',
                'data' => $this->merchantProductService->product($request->user(), $id),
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
                'message' => 'Produk berhasil disimpan',
                'data' => $this->merchantProductService->createProduct(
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
                'message' => 'Produk berhasil disimpan',
                'data' => $this->merchantProductService->updateProduct(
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
                'message' => 'Produk berhasil dihapus dari katalog aktif',
                'data' => $this->merchantProductService->deleteProduct($request->user(), $id),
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

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MerchantProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class MerchantProfileController extends Controller
{
    public function __construct(
        private readonly MerchantProfileService $merchantProfileService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Profil merchant berhasil dimuat',
                'data' => $this->merchantProfileService->profile($request->user()),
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
                'message' => 'Profil merchant berhasil diperbarui',
                'data' => $this->merchantProfileService->updateProfile(
                    $request->user(),
                    $request->all(),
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

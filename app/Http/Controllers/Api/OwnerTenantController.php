<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OwnerTenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OwnerTenantController extends Controller
{
    public function __construct(
        private readonly OwnerTenantService $ownerTenantService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            if (! $this->ownerTenantService->tenantTablesAvailable()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data penghuni belum tersedia',
                    'data' => [],
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Daftar penghuni berhasil dimuat',
                'data' => $this->ownerTenantService->tenants(
                    $request->user(),
                    $request->query('status'),
                ),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function show(Request $request, string $registration): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Daftar penghuni berhasil dimuat',
                'data' => $this->ownerTenantService->tenant($request->user(), $registration),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function approve(Request $request, string $registration): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan kamar disetujui',
                'data' => $this->ownerTenantService->approve($request->user(), $registration),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function reject(Request $request, string $registration): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan kamar ditolak',
                'data' => $this->ownerTenantService->reject($request->user(), $registration),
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

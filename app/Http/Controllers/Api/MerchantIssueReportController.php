<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MerchantIssueReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class MerchantIssueReportController extends Controller
{
    public function __construct(private readonly MerchantIssueReportService $reports) {}

    public function store(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Pengaduan merchant berhasil dikirim',
                'data' => $this->reports->store($request->user(), $request->all()),
            ], 201);
        } catch (Throwable $exception) {
            $status = 500;
            if ($exception instanceof RuntimeException && (int) $exception->getCode() >= 400) {
                $status = (int) $exception->getCode();
            }

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null,
            ], $status);
        }
    }
}

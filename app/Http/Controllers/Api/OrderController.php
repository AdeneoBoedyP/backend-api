<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use App\Services\UserBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly UserBillingService $userBillingService,
    )
    {
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $orders = collect($this->orderService->orders($request->user()))
                ->map(fn (array $order): array => (new OrderResource($order))->resolve($request))
                ->all();

            return $this->success('Pesanan user berhasil dimuat', $orders);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function show(Request $request, string $id): JsonResponse
    {
        try {
            return $this->success(
                'Detail pesanan berhasil dimuat',
                new OrderResource($this->orderService->order($request->user(), $id)),
            );
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        try {
            return $this->success(
                'Pesanan berhasil dibuat',
                new OrderResource($this->orderService->create($request->user(), $request->validated())),
                201,
            );
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function midtransWebhook(Request $request): JsonResponse
    {
        try {
            $result = $this->orderService->handleMidtransNotification($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Notifikasi Midtrans berhasil diproses',
                'data' => $result,
            ], 200);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function createMidtransPayment(Request $request): JsonResponse
    {
        try {
            $payload = $request->all();
            $payload['order_id'] = $payload['order_id'] ?? $payload['orderId'] ?? null;
            $payload['customer_name'] = $payload['customer_name'] ?? $payload['customerName'] ?? null;
            $payload['customer_email'] = $payload['customer_email'] ?? $payload['customerEmail'] ?? null;
            $payload['midtrans_order_id'] = $payload['midtrans_order_id'] ?? $payload['midtransOrderId'] ?? null;
            $payload['payment_method'] = $payload['payment_method'] ?? $payload['paymentMethod'] ?? null;

            $data = validator($payload, [
                'action' => 'nullable|string',
                'order_id' => 'nullable|string',
                'amount' => 'nullable|numeric',
                'customer_name' => 'nullable|string',
                'customer_email' => 'nullable|string',
                'midtrans_order_id' => 'nullable|string',
                'payment_method' => 'nullable|string',
            ])->validate();

            $action = trim((string) ($data['action'] ?? 'create'));
            $allowedActions = ['create', 'create_order_payment', 'sync_order_status', 'sync_status'];
            if (! in_array($action, $allowedActions, true)) {
                throw new RuntimeException('Aksi Midtrans tidak didukung', 400);
            }

            if ($action === 'create_order_payment') {
                $payload = $this->orderService->createMidtransPayment($request->user(), $data);
                $payload = array_merge([
                    'token' => null,
                    'redirect_url' => null,
                    'payment_url' => null,
                    'payment_status' => 'waiting_payment',
                    'midtrans_order_id' => null,
                ], $payload);

                $message = 'Midtrans pembayaran pesanan berhasil dibuat';
            } elseif ($action === 'sync_order_status') {
                $payload = $this->orderService->syncMidtransStatus($request->user(), $data);
                $message = 'Midtrans status pembayaran berhasil disinkronkan';
            } elseif ($action === 'sync_status') {
                $payload = $this->userBillingService->syncMidtransStatus($request->user(), $data);
                $message = 'Status Midtrans berhasil disinkronkan';
            } else {
                $payload = $this->userBillingService->createMidtransPayment($request->user(), $data);
                $message = 'Midtrans pembayaran berhasil dibuat';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $payload,
            ], 200);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        try {
            return $this->success(
                'Pesanan berhasil dibatalkan',
                new OrderResource($this->orderService->cancelOrder($request->user(), $id)),
            );
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function confirmPayment(Request $request, string $id): JsonResponse
    {
        try {
            return $this->success(
                'Pembayaran dikirim ke merchant',
                new OrderResource($this->orderService->confirmPayment($request->user(), $id)),
            );
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function cancelSubscription(Request $request, string $id): JsonResponse
    {
        try {
            return $this->success(
                'Langganan akan berhenti saat periode selesai',
                new OrderResource($this->orderService->cancelSubscription($request->user(), $id)),
            );
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    private function success(string $message, mixed $data, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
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

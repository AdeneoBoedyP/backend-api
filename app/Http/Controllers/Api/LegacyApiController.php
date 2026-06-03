<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class LegacyApiController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        return app(AuthController::class)->me($request);
    }

    public function logout(Request $request): JsonResponse
    {
        return app(AuthController::class)->logout($request);
    }

    public function userOrders(Request $request): JsonResponse
    {
        $id = $this->optionalId($request);

        return $id !== ''
            ? app(OrderController::class)->show($request, $id)
            : app(OrderController::class)->index($request);
    }

    public function updateUserOrder(Request $request): JsonResponse
    {
        $id = $this->id($request);
        $action = strtolower((string) $request->input('action', ''));

        return match ($action) {
            'confirm_payment' => app(OrderController::class)->confirmPayment($request, $id),
            'cancel_subscription' => app(OrderController::class)->cancelSubscription($request, $id),
            default => app(OrderController::class)->cancel($request, $id),
        };
    }

    public function merchantOrders(Request $request): JsonResponse
    {
        $id = $this->optionalId($request);

        return $id !== ''
            ? app(MerchantOrderController::class)->show($request, $id)
            : app(MerchantOrderController::class)->index($request);
    }

    public function updateMerchantOrder(Request $request): JsonResponse
    {
        return app(MerchantOrderController::class)->update($request, $this->id($request));
    }

    public function updateMerchantProduct(Request $request): JsonResponse
    {
        return app(MerchantProductController::class)->update($request, $this->id($request));
    }

    public function deleteMerchantProduct(Request $request): JsonResponse
    {
        return app(MerchantProductController::class)->destroy($request, $this->id($request));
    }

    public function updateMerchantPromo(Request $request): JsonResponse
    {
        return app(MerchantPromoController::class)->update($request, $this->id($request));
    }

    public function deleteMerchantPromo(Request $request): JsonResponse
    {
        return app(MerchantPromoController::class)->destroy($request, $this->id($request));
    }

    public function updateLaundryEstimate(Request $request): JsonResponse
    {
        return app(MerchantLaundryEstimateController::class)->update($request, $this->id($request));
    }

    public function deleteLaundryEstimate(Request $request): JsonResponse
    {
        return app(MerchantLaundryEstimateController::class)->destroy($request, $this->id($request));
    }

    public function ownerRooms(Request $request): JsonResponse
    {
        $id = $this->optionalId($request);

        return $id !== ''
            ? app(OwnerRoomController::class)->show($request, $id)
            : app(OwnerRoomController::class)->index($request);
    }

    public function updateOwnerListing(Request $request): JsonResponse
    {
        return app(OwnerListingController::class)->update($request, $this->id($request));
    }

    public function updateOwnerRoom(Request $request): JsonResponse
    {
        return app(OwnerRoomController::class)->update($request, $this->id($request));
    }

    public function deleteOwnerRoom(Request $request): JsonResponse
    {
        return app(OwnerRoomController::class)->destroy($request, $this->id($request));
    }

    public function updateOwnerFinance(Request $request): JsonResponse
    {
        $id = (string) ($request->input('payment_id') ?? $request->input('paymentId') ?? $request->input('id') ?? '');

        return app(OwnerFinanceController::class)->confirm($request, $id);
    }

    public function readUserNotification(Request $request): JsonResponse
    {
        return $this->readNotification($request, NotificationController::class);
    }

    public function readMerchantNotification(Request $request): JsonResponse
    {
        return $this->readNotification($request, MerchantNotificationController::class);
    }

    public function readOwnerNotification(Request $request): JsonResponse
    {
        return $this->readNotification($request, OwnerNotificationController::class);
    }

    public function ownerTenantAction(Request $request, string $registration): JsonResponse
    {
        $action = strtolower((string) $request->input('action', 'approve'));

        return $action === 'reject'
            ? app(OwnerTenantController::class)->reject($request, $registration)
            : app(OwnerTenantController::class)->approve($request, $registration);
    }

    public function accepted(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Request diterima oleh backend Laravel',
            'data' => [],
        ]);
    }

    private function readNotification(Request $request, string $controller): JsonResponse
    {
        $action = strtolower((string) $request->input('action', ''));
        if ($action === 'read_all' || $action === 'mark_all_read' || ! $request->filled('id')) {
            return app($controller)->readAll($request);
        }

        return app($controller)->read($request);
    }

    private function id(Request $request): string
    {
        $id = $this->optionalId($request);

        if ($id === '') {
            throw new RuntimeException('ID wajib diisi', 400);
        }

        return $id;
    }

    private function optionalId(Request $request): string
    {
        return (string) ($request->route('id')
            ?? $request->query('id')
            ?? $request->input('id')
            ?? $request->input('order_id')
            ?? $request->input('orderId')
            ?? '');
    }
}

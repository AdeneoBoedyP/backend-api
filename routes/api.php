<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CateringPackageCategoryController;
use App\Http\Controllers\Api\CateringSubscriberController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\MerchantDashboardController;
use App\Http\Controllers\Api\MerchantLaundryEstimateController;
use App\Http\Controllers\Api\MerchantNotificationController;
use App\Http\Controllers\Api\MerchantOrderController;
use App\Http\Controllers\Api\MerchantProductController;
use App\Http\Controllers\Api\MerchantProfileController;
use App\Http\Controllers\Api\MerchantPromoController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OwnerDashboardController;
use App\Http\Controllers\Api\OwnerFinanceController;
use App\Http\Controllers\Api\OwnerListingController;
use App\Http\Controllers\Api\OwnerNotificationController;
use App\Http\Controllers\Api\OwnerProfileController;
use App\Http\Controllers\Api\OwnerRoomController;
use App\Http\Controllers\Api\OwnerTenantController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PublicKosListingController;
use App\Http\Controllers\Api\PublicLaundryPlaceController;
use App\Http\Controllers\Api\TransactionReceiptController;
use App\Http\Controllers\Api\UserBillingController;
use App\Http\Controllers\Api\UserFavoriteMerchantController;
use App\Http\Controllers\Api\UserRatingController;
use Illuminate\Support\Facades\Route;

Route::post('midtrans/webhook', [OrderController::class, 'midtransWebhook']);
Route::get('kos-listings', [PublicKosListingController::class, 'index']);
Route::get('kos-listings/{id}', [PublicKosListingController::class, 'show']);
Route::get('laundry-places', [PublicLaundryPlaceController::class, 'index']);

Route::prefix('auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::prefix('merchant')->group(function (): void {
        Route::get('dashboard', [MerchantDashboardController::class, 'show']);
        Route::get('orders', [MerchantOrderController::class, 'index']);
        Route::get('orders/{id}', [MerchantOrderController::class, 'show']);
        Route::put('orders/{id}', [MerchantOrderController::class, 'update']);
        Route::get('products', [MerchantProductController::class, 'index']);
        Route::get('products/{id}', [MerchantProductController::class, 'show']);
        Route::post('products', [MerchantProductController::class, 'store']);
        Route::put('products/{id}', [MerchantProductController::class, 'update']);
        Route::delete('products/{id}', [MerchantProductController::class, 'destroy']);
        Route::get('laundry-estimates', [MerchantLaundryEstimateController::class, 'index']);
        Route::post('laundry-estimates', [MerchantLaundryEstimateController::class, 'store']);
        Route::put('laundry-estimates/{id}', [MerchantLaundryEstimateController::class, 'update']);
        Route::delete('laundry-estimates/{id}', [MerchantLaundryEstimateController::class, 'destroy']);
        Route::get('profile', [MerchantProfileController::class, 'show']);
        Route::put('profile', [MerchantProfileController::class, 'update']);
        Route::get('promos', [MerchantPromoController::class, 'index']);
        Route::get('promos/{id}', [MerchantPromoController::class, 'show']);
        Route::post('promos', [MerchantPromoController::class, 'store']);
        Route::put('promos/{id}', [MerchantPromoController::class, 'update']);
        Route::delete('promos/{id}', [MerchantPromoController::class, 'destroy']);
        Route::get('catering-subscribers', [CateringSubscriberController::class, 'index']);
        Route::get('catering-package-categories', [CateringPackageCategoryController::class, 'index']);
        Route::post('catering-package-categories', [CateringPackageCategoryController::class, 'store']);
        Route::put('catering-package-categories', [CateringPackageCategoryController::class, 'update']);
        Route::delete('catering-package-categories', [CateringPackageCategoryController::class, 'destroy']);
        Route::get('notifications', [MerchantNotificationController::class, 'index']);
        Route::put('notifications/read', [MerchantNotificationController::class, 'read']);
        Route::put('notifications/read-all', [MerchantNotificationController::class, 'readAll']);
    });

    Route::prefix('owner')->middleware('owner')->group(function (): void {
        Route::get('dashboard', [OwnerDashboardController::class, 'show']);
        Route::get('profile', [OwnerProfileController::class, 'show']);
        Route::put('profile', [OwnerProfileController::class, 'update']);
        Route::get('notifications', [OwnerNotificationController::class, 'index']);
        Route::put('notifications/read', [OwnerNotificationController::class, 'read']);
        Route::put('notifications/read-all', [OwnerNotificationController::class, 'readAll']);
        Route::get('finance', [OwnerFinanceController::class, 'show']);
        Route::put('finance/payments/{payment}/confirm', [OwnerFinanceController::class, 'confirm']);

        Route::get('listings', [OwnerListingController::class, 'index']);
        Route::get('listings/{id}', [OwnerListingController::class, 'show']);
        Route::post('listings', [OwnerListingController::class, 'store']);
        Route::put('listings/{id}', [OwnerListingController::class, 'update']);
        Route::delete('listings/{id}', [OwnerListingController::class, 'destroy']);

        Route::get('facilities', [OwnerRoomController::class, 'facilities']);

        Route::get('rooms', [OwnerRoomController::class, 'index']);
        Route::get('rooms/{id}', [OwnerRoomController::class, 'show']);
        Route::post('rooms', [OwnerRoomController::class, 'store']);
        Route::put('rooms/{id}', [OwnerRoomController::class, 'update']);
        Route::delete('rooms/{id}', [OwnerRoomController::class, 'destroy']);

        Route::get('tenants', [OwnerTenantController::class, 'index']);
        Route::get('tenants/{registration}', [OwnerTenantController::class, 'show']);
        Route::put('tenants/{registration}/approve', [OwnerTenantController::class, 'approve']);
        Route::put('tenants/{registration}/reject', [OwnerTenantController::class, 'reject']);
    });

    Route::get('dashboard', [DashboardController::class, 'show']);
    Route::get('merchants', [MerchantController::class, 'index']);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::put('notifications/read', [NotificationController::class, 'read']);
    Route::put('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::get('user/billings', [UserBillingController::class, 'index']);
    Route::put('user/billings', [UserBillingController::class, 'update']);
    Route::get('user/favorite-merchants', [UserFavoriteMerchantController::class, 'index']);
    Route::post('user/favorite-merchants', [UserFavoriteMerchantController::class, 'store']);
    Route::delete('user/favorite-merchants', [UserFavoriteMerchantController::class, 'destroy']);
    Route::get('user/ratings', [UserRatingController::class, 'show']);
    Route::post('user/ratings', [UserRatingController::class, 'store']);
    Route::put('user/ratings', [UserRatingController::class, 'update']);
    Route::delete('user/ratings', [UserRatingController::class, 'destroy']);
    Route::get('user/transaction-receipts', [TransactionReceiptController::class, 'show']);
    Route::post('user/transaction-receipts', [TransactionReceiptController::class, 'store']);
    Route::get('user/catering-subscribers', [CateringSubscriberController::class, 'index']);
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{id}', [OrderController::class, 'show']);
    Route::put('orders/{id}/cancel', [OrderController::class, 'cancel']);
    Route::put('orders/{id}/confirm-payment', [OrderController::class, 'confirmPayment']);
    Route::put('orders/{id}/cancel-subscription', [OrderController::class, 'cancelSubscription']);
    Route::post('midtrans', [OrderController::class, 'createMidtransPayment']);
    Route::get('profile', [ProfileController::class, 'show']);
    Route::put('profile', [ProfileController::class, 'update']);
    Route::post('profile/connect-kos', [ProfileController::class, 'connectKos']);
    Route::post('profile/change-password', [ProfileController::class, 'changePassword']);
});

<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KosController;
use App\Http\Controllers\Admin\MerchantComplaintController;
use App\Http\Controllers\Admin\MerchantController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OwnerController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/login');

Route::prefix('admin')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('admin.login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('admin.login.submit');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('admin.logout');

    Route::middleware('admin')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('admin.dashboard');

        Route::get('/users', [UserController::class, 'index'])
            ->name('admin.users.index');

        Route::get('/users/{id}', [UserController::class, 'show'])
            ->name('admin.users.show');

        Route::get('/owners', [OwnerController::class, 'index'])
            ->name('admin.owners.index');

        Route::get('/owners/verifications', [OwnerController::class, 'verifications'])
            ->name('admin.owners.verifications.index');

        Route::get('/owners/verifications/{id}', [OwnerController::class, 'showVerification'])
            ->name('admin.owners.verifications.show');

        Route::put('/owners/verifications/{id}/approve', [OwnerController::class, 'approveVerification'])
            ->name('admin.owners.verifications.approve');

        Route::put('/owners/verifications/{id}/reject', [OwnerController::class, 'rejectVerification'])
            ->name('admin.owners.verifications.reject');

        Route::get('/owners/facilities', [OwnerController::class, 'facilities'])
            ->name('admin.owners.facilities.index');

        Route::post('/owners/facilities', [OwnerController::class, 'storeFacility'])
            ->name('admin.owners.facilities.store');

        Route::get('/owners/facilities/{facility}/edit', [OwnerController::class, 'editFacility'])
            ->name('admin.owners.facilities.edit');

        Route::put('/owners/facilities/{facility}', [OwnerController::class, 'updateFacility'])
            ->name('admin.owners.facilities.update');

        Route::delete('/owners/facilities/{facility}', [OwnerController::class, 'destroyFacility'])
            ->name('admin.owners.facilities.destroy');

        Route::get('/owners/{id}', [OwnerController::class, 'show'])
            ->name('admin.owners.show');

        Route::get('/merchants', [MerchantController::class, 'index'])
            ->name('admin.merchants.index');

        Route::get('/merchants/create', [MerchantController::class, 'create'])
            ->name('admin.merchants.create');

        Route::post('/merchants', [MerchantController::class, 'store'])
            ->name('admin.merchants.store');

        Route::get('/merchants/{id}/edit', [MerchantController::class, 'edit'])
            ->name('admin.merchants.edit');

        Route::put('/merchants/{id}', [MerchantController::class, 'update'])
            ->name('admin.merchants.update');

        Route::delete('/merchants/{id}', [MerchantController::class, 'destroy'])
            ->name('admin.merchants.destroy');

        Route::get('/merchants/catering-categories', [MerchantController::class, 'cateringCategories'])
            ->name('admin.merchants.catering-categories.index');

        Route::post('/merchants/catering-categories', [MerchantController::class, 'storeCateringCategory'])
            ->name('admin.merchants.catering-categories.store');

        Route::get('/merchants/catering-categories/{category}/edit', [MerchantController::class, 'editCateringCategory'])
            ->name('admin.merchants.catering-categories.edit');

        Route::put('/merchants/catering-categories/{category}', [MerchantController::class, 'updateCateringCategory'])
            ->name('admin.merchants.catering-categories.update');

        Route::delete('/merchants/catering-categories/{category}', [MerchantController::class, 'destroyCateringCategory'])
            ->name('admin.merchants.catering-categories.destroy');

        Route::get('/pengaduan-merchant', [MerchantComplaintController::class, 'index'])
            ->name('admin.merchant-complaints.index');

        Route::redirect('/merchant-complaints', '/admin/pengaduan-merchant');

        Route::get('/merchants/{id}', [MerchantController::class, 'show'])
            ->name('admin.merchants.show');

        Route::get('/kos', [KosController::class, 'index'])
            ->name('admin.kos.index');

        Route::get('/kos/{id}', [KosController::class, 'show'])
            ->name('admin.kos.show');

        Route::get('/payments', [PaymentController::class, 'index'])
            ->name('admin.payments.index');

        Route::get('/payments/{id}', [PaymentController::class, 'show'])
            ->name('admin.payments.show');

        Route::get('/notifications', [NotificationController::class, 'index'])
            ->name('admin.notifications.index');

        Route::get('/notifications/{id}', [NotificationController::class, 'show'])
            ->name('admin.notifications.show');

    });
});

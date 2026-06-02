<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KosController;
use App\Http\Controllers\Admin\MerchantController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OwnerController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\UserController;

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

        Route::get('/owners/{id}', [OwnerController::class, 'show'])
            ->name('admin.owners.show');

        Route::get('/merchants', [MerchantController::class, 'index'])
            ->name('admin.merchants.index');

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

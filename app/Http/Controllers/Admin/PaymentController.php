<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\PaymentService;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {
    }

    public function index(): View
    {
        return view('admin.payments.index', [
            'payments' => $this->paymentService->paginatePayments(),
            'search' => request('search'),
        ]);
    }

    public function show(int $id): View
    {
        return view('admin.payments.show', [
            'payment' => $this->paymentService->getPayment($id),
        ]);
    }
}

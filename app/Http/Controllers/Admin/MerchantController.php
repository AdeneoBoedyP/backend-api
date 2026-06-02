<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\MerchantService;
use Illuminate\View\View;

class MerchantController extends Controller
{
    public function __construct(
        private MerchantService $merchantService
    ) {
    }

    public function index(): View
    {
        return view('admin.merchants.index', [
            'merchants' => $this->merchantService->paginateMerchants(),
            'search' => request('search'),
        ]);
    }

    public function show(string $id): View
    {
        return view('admin.merchants.show', [
            'merchant' => $this->merchantService->getMerchant($id),
            'stats' => $this->merchantService->getMerchantStats($id),
            'products' => $this->merchantService->getMerchantProducts($id),
            'promos' => $this->merchantService->getMerchantPromos($id),
            'recentOrders' => $this->merchantService->getRecentOrders($id),
        ]);
    }
}

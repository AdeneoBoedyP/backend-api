<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\MerchantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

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

    public function cateringCategories(Request $request): View
    {
        return view('admin.merchants.catering-categories.index', [
            'categories' => $this->merchantService->paginateCateringCategories(),
            'merchants' => $this->merchantService->cateringMerchants(),
            'search' => $request->query('search'),
            'scope' => $request->query('scope', 'all'),
        ]);
    }

    public function storeCateringCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scope' => ['required', 'in:global,merchant'],
            'merchant_id' => ['nullable', 'string', 'exists:merchants,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $this->merchantService->createCateringCategory($data, auth()->id());
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->withErrors(['category_name' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.merchants.catering-categories.index')
            ->with('success', 'Kategori paket catering berhasil ditambahkan.');
    }

    public function editCateringCategory(string $category): View
    {
        return view('admin.merchants.catering-categories.edit', [
            'category' => $this->merchantService->getCateringCategory($category),
            'merchants' => $this->merchantService->cateringMerchants(),
        ]);
    }

    public function updateCateringCategory(Request $request, string $category): RedirectResponse
    {
        $data = $request->validate([
            'category_name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scope' => ['required', 'in:global,merchant'],
            'merchant_id' => ['nullable', 'string', 'exists:merchants,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $this->merchantService->updateCateringCategory($category, $data);
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->withErrors(['category_name' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.merchants.catering-categories.index')
            ->with('success', 'Kategori paket catering berhasil diperbarui.');
    }

    public function destroyCateringCategory(string $category): RedirectResponse
    {
        $deleted = $this->merchantService->deleteCateringCategory($category);

        return redirect()
            ->route('admin.merchants.catering-categories.index')
            ->with(
                $deleted ? 'success' : 'warning',
                $deleted
                    ? 'Kategori paket catering berhasil dihapus.'
                    : 'Kategori sedang dipakai produk dan tidak bisa dihapus.'
            );
    }
}

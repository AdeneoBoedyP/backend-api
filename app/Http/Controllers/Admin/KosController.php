<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\KosService;
use Illuminate\View\View;

class KosController extends Controller
{
    public function __construct(
        private KosService $kosService
    ) {
    }

    public function index(): View
    {
        return view('admin.kos.index', [
            'kosListings' => $this->kosService->paginateKos(),
            'search' => request('search'),
        ]);
    }

    public function show(string $id): View
    {
        return view('admin.kos.show', [
            'kos' => $this->kosService->getKos($id),
            'stats' => $this->kosService->getKosStats($id),
            'rooms' => $this->kosService->getKosRooms($id),
            'registrations' => $this->kosService->getRecentRegistrations($id),
        ]);
    }
}

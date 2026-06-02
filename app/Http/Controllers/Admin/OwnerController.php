<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\OwnerService;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function __construct(
        private OwnerService $ownerService
    ) {
    }

    public function index(): View
    {
        return view('admin.owners.index', [
            'owners' => $this->ownerService->paginateOwners(),
        ]);
    }

    public function show(string $id): View
    {
        return view('admin.owners.show', [
            'owner' => $this->ownerService->getOwner($id),
            'stats' => $this->ownerService->getOwnerStats($id),
            'properties' => $this->ownerService->getOwnerProperties($id),
        ]);
    }
}

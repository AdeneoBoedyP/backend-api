<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\OwnerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function verifications(Request $request): View
    {
        return view('admin.owners.verifications.index', [
            'owners' => $this->ownerService->paginateOwnerVerifications(
                $request->query('status') !== null ? (string) $request->query('status') : null,
            ),
            'status' => $request->query('status', 'all'),
        ]);
    }

    public function showVerification(string $id): View
    {
        return view('admin.owners.verifications.show', [
            'owner' => $this->ownerService->getOwnerVerification($id),
        ]);
    }

    public function approveVerification(string $id): RedirectResponse
    {
        $this->ownerService->approveOwnerVerification($id, auth()->id());

        return redirect()
            ->route('admin.owners.verifications.show', $id)
            ->with('success', 'Verifikasi owner berhasil disetujui.');
    }

    public function rejectVerification(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->ownerService->rejectOwnerVerification($id, $data['reason'], auth()->id());

        return redirect()
            ->route('admin.owners.verifications.show', $id)
            ->with('warning', 'Verifikasi owner ditolak.');
    }

    public function facilities(): View
    {
        return view('admin.owners.facilities.index', [
            'facilities' => $this->ownerService->paginateFacilities(),
        ]);
    }

    public function storeFacility(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:facilities,name'],
        ]);

        $this->ownerService->createFacility($data['name'], auth()->id());

        return redirect()
            ->route('admin.owners.facilities.index')
            ->with('success', 'Fasilitas kos berhasil ditambahkan.');
    }

    public function editFacility(int $facility): View
    {
        return view('admin.owners.facilities.edit', [
            'facility' => $this->ownerService->getFacility($facility),
        ]);
    }

    public function updateFacility(Request $request, int $facility): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:facilities,name,' . $facility],
        ]);

        $this->ownerService->updateFacility($facility, $data['name']);

        return redirect()
            ->route('admin.owners.facilities.index')
            ->with('success', 'Fasilitas kos berhasil diperbarui.');
    }

    public function destroyFacility(int $facility): RedirectResponse
    {
        $deleted = $this->ownerService->deleteFacility($facility);

        return redirect()
            ->route('admin.owners.facilities.index')
            ->with(
                $deleted ? 'success' : 'warning',
                $deleted
                    ? 'Fasilitas kos berhasil dihapus.'
                    : 'Fasilitas sedang dipakai kamar/kos dan tidak bisa dihapus.'
            );
    }
}

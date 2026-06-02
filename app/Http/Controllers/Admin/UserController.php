<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\UserService;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private UserService $userService
    ) {
    }

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => $this->userService->paginateUsers(),
            'search' => request('search'),
        ]);
    }

    public function show(string $id): View
    {
        return view('admin.users.show', [
            'user' => $this->userService->getUser($id),
        ]);
    }
}

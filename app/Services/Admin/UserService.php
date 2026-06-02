<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserService
{
    public function paginateUsers(): LengthAwarePaginator
    {
        $search = request('search');

        return User::query()
            ->select([
                'id',
                'display_name',
                'email',
                'role',
                'phone',
                'created_at',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('display_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function getUser(string $id): User
    {
        return User::query()->findOrFail($id);
    }
}

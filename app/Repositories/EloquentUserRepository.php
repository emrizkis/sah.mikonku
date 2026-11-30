<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\UserRepositoryContract;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentUserRepository implements UserRepositoryContract
{
    public function paginateForAdmin(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        $clean = $this->escapeLikeTerm($search);

        return User::query()
            ->with(['role', 'assignedInvitations:id,title,slug'])
            ->when($clean !== null, function ($query) use ($clean): void {
                $pattern = "%{$clean}%";
                $query->where(function ($sub) use ($pattern): void {
                    $sub->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern);
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countSuperAdmins(): int
    {
        return User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', Role::SUPER_ADMIN_SLUG))
            ->orWhere(fn ($q) => $q->where('is_admin', true)->whereNull('role_id'))
            ->count();
    }

    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    public function update(User $user, array $attributes): User
    {
        $user->update($attributes);

        return $user->refresh();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    private function escapeLikeTerm(?string $search): ?string
    {
        if ($search === null) {
            return null;
        }

        $trimmed = mb_substr(trim($search), 0, 100);
        if ($trimmed === '') {
            return null;
        }

        return addcslashes($trimmed, '%_\\');
    }
}

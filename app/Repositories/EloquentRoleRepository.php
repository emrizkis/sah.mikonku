<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\RoleRepositoryContract;
use App\Models\Role;
use Illuminate\Support\Collection;

class EloquentRoleRepository implements RoleRepositoryContract
{
    public function allWithUserCount(): Collection
    {
        return Role::query()
            ->withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }

    public function findById(int $id): ?Role
    {
        return Role::query()->find($id);
    }

    public function create(array $attributes): Role
    {
        return Role::query()->create($attributes);
    }

    public function update(Role $role, array $attributes): Role
    {
        $role->update($attributes);

        return $role->refresh();
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }
}

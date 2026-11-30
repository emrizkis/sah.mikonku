<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Role;
use Illuminate\Support\Collection;

interface RoleRepositoryContract
{
    /**
     * @return Collection<int, Role>
     */
    public function allWithUserCount(): Collection;

    public function findById(int $id): ?Role;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Role;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Role $role, array $attributes): Role;

    public function delete(Role $role): void;
}

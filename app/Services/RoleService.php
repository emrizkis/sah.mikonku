<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\RoleRepositoryContract;
use App\Enums\Permission;
use App\Models\Role;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RoleService
{
    public function __construct(
        private readonly RoleRepositoryContract $roles,
    ) {}

    /**
     * @return Collection<int, Role>
     */
    public function listAll(): Collection
    {
        return $this->roles->allWithUserCount();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Role
    {
        $permissions = $this->normalizePermissions($data['permissions'] ?? []);
        $baseSlug = Str::slug((string) ($data['slug'] ?? $data['name']));

        return $this->roles->create([
            'name' => trim((string) $data['name']),
            'slug' => $baseSlug,
            'description' => ($desc = trim((string) ($data['description'] ?? ''))) !== '' ? $desc : null,
            'is_system' => false,
            'permissions' => $permissions,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data): Role
    {
        if ($role->isSuperAdmin()) {
            return $this->roles->update($role, [
                'name' => trim((string) $data['name']),
                'description' => ($desc = trim((string) ($data['description'] ?? ''))) !== '' ? $desc : null,
                'permissions' => Permission::allValues(),
            ]);
        }

        return $this->roles->update($role, [
            'name' => trim((string) $data['name']),
            'slug' => Str::slug((string) ($data['slug'] ?? $data['name'])),
            'description' => ($desc = trim((string) ($data['description'] ?? ''))) !== '' ? $desc : null,
            'permissions' => $this->normalizePermissions($data['permissions'] ?? []),
        ]);
    }

    public function delete(Role $role): void
    {
        if ($role->is_system || $role->isSuperAdmin()) {
            throw new DomainException('Role sistem (Super Admin) tidak dapat dihapus.');
        }

        if ($role->users()->exists()) {
            throw new DomainException('Role ini masih dipakai oleh akun aktif. Pindahkan role akun tersebut terlebih dahulu.');
        }

        $this->roles->delete($role);
    }

    /**
     * Ensure dependent view permissions are automatically enabled when a write permission is granted.
     *
     * @param  array<int, string>  $rawPermissions
     * @return list<string>
     */
    private function normalizePermissions(array $rawPermissions): array
    {
        $valid = array_values(array_intersect(Permission::allValues(), $rawPermissions));

        $implications = [
            Permission::CreateInvitations->value => [Permission::ViewInvitations->value],
            Permission::EditInvitations->value => [Permission::ViewInvitations->value],
            Permission::SetPrimaryInvitation->value => [Permission::ViewInvitations->value],
            Permission::DeleteInvitations->value => [Permission::ViewInvitations->value],
            Permission::ManageGuests->value => [Permission::ViewInvitations->value, Permission::ViewGuests->value],
            Permission::ViewGuests->value => [Permission::ViewInvitations->value],
            Permission::ModerateRsvps->value => [Permission::ViewInvitations->value, Permission::ViewRsvps->value],
            Permission::ExportRsvps->value => [Permission::ViewInvitations->value, Permission::ViewRsvps->value],
            Permission::ViewRsvps->value => [Permission::ViewInvitations->value],
        ];

        foreach ($valid as $perm) {
            if (isset($implications[$perm])) {
                foreach ($implications[$perm] as $required) {
                    if (! in_array($required, $valid, true)) {
                        $valid[] = $required;
                    }
                }
            }
        }

        return array_values(array_unique($valid));
    }
}

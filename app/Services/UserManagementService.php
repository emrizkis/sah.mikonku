<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\RoleRepositoryContract;
use App\Contracts\Repositories\UserRepositoryContract;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserManagementService
{
    public function __construct(
        private readonly UserRepositoryContract $users,
        private readonly RoleRepositoryContract $roles,
    ) {}

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(?string $search = null): LengthAwarePaginator
    {
        return $this->users->paginateForAdmin($search);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $invitationIds
     */
    public function create(User $actor, array $data, array $invitationIds = []): User
    {
        $role = $this->roles->findById((int) $data['role_id']);
        if ($role === null) {
            throw new DomainException('Role tidak ditemukan.');
        }

        if ($role->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            throw new DomainException('Hanya Super Admin yang dapat membuat akun dengan role Super Admin.');
        }

        return DB::transaction(function () use ($data, $role, $invitationIds): User {
            $restrict = ! $role->isSuperAdmin() && (bool) ($data['restrict_to_assigned_invitations'] ?? false);

            $user = $this->users->create([
                'name' => trim((string) $data['name']),
                'email' => strtolower(trim((string) $data['email'])),
                'password' => Hash::make((string) $data['password']),
                'is_admin' => true,
                'role_id' => $role->id,
                'restrict_to_assigned_invitations' => $restrict,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignedInvitations()->sync($restrict ? $invitationIds : []);

            return $user->load(['role', 'assignedInvitations']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $invitationIds
     */
    public function update(User $actor, User $target, array $data, array $invitationIds = []): User
    {
        $role = $this->roles->findById((int) $data['role_id']);
        if ($role === null) {
            throw new DomainException('Role tidak ditemukan.');
        }

        if (($role->isSuperAdmin() || $target->isSuperAdmin()) && ! $actor->isSuperAdmin()) {
            throw new DomainException('Hanya Super Admin yang dapat mengubah akun atau role Super Admin.');
        }

        if ($target->isSuperAdmin() && ! $role->isSuperAdmin() && $this->users->countSuperAdmins() <= 1) {
            throw new DomainException('Tidak dapat menurunkan role Super Admin terakhir.');
        }

        return DB::transaction(function () use ($target, $data, $role, $invitationIds): User {
            $restrict = ! $role->isSuperAdmin() && (bool) ($data['restrict_to_assigned_invitations'] ?? false);

            $payload = [
                'name' => trim((string) $data['name']),
                'email' => strtolower(trim((string) $data['email'])),
                'is_admin' => true,
                'role_id' => $role->id,
                'restrict_to_assigned_invitations' => $restrict,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make((string) $data['password']);
            }

            $updated = $this->users->update($target, $payload);
            $updated->assignedInvitations()->sync($restrict ? $invitationIds : []);
            $updated->clearAssignedInvitationCache();

            return $updated->load(['role', 'assignedInvitations']);
        });
    }

    public function delete(User $actor, User $target): void
    {
        if ($actor->id === $target->id) {
            throw new DomainException('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($target->isSuperAdmin()) {
            if (! $actor->isSuperAdmin()) {
                throw new DomainException('Hanya Super Admin yang dapat menghapus akun Super Admin.');
            }
            if ($this->users->countSuperAdmins() <= 1) {
                throw new DomainException('Tidak dapat menghapus Super Admin terakhir.');
            }
        }

        $this->users->delete($target);
    }
}

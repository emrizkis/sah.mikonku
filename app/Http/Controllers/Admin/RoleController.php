<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveRoleRequest;
use App\Models\Role;
use App\Services\RoleService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roles,
    ) {}

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => $this->roles->listAll(),
            'permissionGroups' => Permission::grouped(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.form', [
            'role' => new Role(['permissions' => [Permission::ViewInvitations->value]]),
            'permissionGroups' => Permission::grouped(),
            'isEdit' => false,
        ]);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $role = $this->roles->create($request->validated());

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Role \"{$role->name}\" berhasil digenerate.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $role,
            'permissionGroups' => Permission::grouped(),
            'isEdit' => true,
        ]);
    }

    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        $updated = $this->roles->update($role, $request->validated());

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Role \"{$updated->name}\" berhasil diperbarui.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        try {
            $name = $role->name;
            $this->roles->delete($role);

            return redirect()
                ->route('admin.roles.index')
                ->with('status', "Role \"{$name}\" berhasil dihapus.");
        } catch (DomainException $e) {
            return back()->withErrors(['role' => $e->getMessage()]);
        }
    }
}

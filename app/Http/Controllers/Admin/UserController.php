<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\Repositories\InvitationRepositoryContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\RoleService;
use App\Services\UserManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users,
        private readonly RoleService $roles,
        private readonly InvitationRepositoryContract $invitations,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();

        return view('admin.users.index', [
            'users' => $this->users->paginate($search),
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $actor = $request->user();
        $roles = $this->roles->listAll()->when(
            ! $actor?->isSuperAdmin(),
            fn ($col) => $col->reject(fn ($role) => $role->isSuperAdmin())
        );

        return view('admin.users.form', [
            'account' => new User,
            'roles' => $roles,
            'invitations' => $this->invitations->allForSelect(),
            'assignedIds' => [],
            'isEdit' => false,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        try {
            /** @var User $actor */
            $actor = $request->user();
            $created = $this->users->create($actor, $request->validated(), $request->invitationIds());

            return redirect()
                ->route('admin.users.index')
                ->with('status', "Akun \"{$created->name}\" ({$created->email}) berhasil dibuat.");
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['role_id' => $e->getMessage()]);
        }
    }

    public function edit(Request $request, User $user): View
    {
        $actor = $request->user();
        $roles = $this->roles->listAll()->when(
            ! $actor?->isSuperAdmin(),
            fn ($col) => $col->reject(fn ($role) => $role->isSuperAdmin())
        );

        return view('admin.users.form', [
            'account' => $user,
            'roles' => $roles,
            'invitations' => $this->invitations->allForSelect(),
            'assignedIds' => $user->assignedInvitationIds(),
            'isEdit' => true,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        try {
            /** @var User $actor */
            $actor = $request->user();
            $updated = $this->users->update($actor, $user, $request->validated(), $request->invitationIds());

            return redirect()
                ->route('admin.users.index')
                ->with('status', "Akun \"{$updated->name}\" berhasil diperbarui.");
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['role_id' => $e->getMessage()]);
        }
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        try {
            /** @var User $actor */
            $actor = $request->user();
            $name = $user->name;
            $this->users->delete($actor, $user);

            return redirect()
                ->route('admin.users.index')
                ->with('status', "Akun \"{$name}\" berhasil dihapus.");
        } catch (DomainException $e) {
            return back()->withErrors(['user' => $e->getMessage()]);
        }
    }
}

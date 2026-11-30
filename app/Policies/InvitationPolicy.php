<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ViewInvitations);
    }

    public function view(User $user, Invitation $invitation): bool
    {
        return $user->hasPermission(Permission::ViewInvitations)
            && $user->canAccessInvitation($invitation);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::CreateInvitations);
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $user->hasPermission(Permission::EditInvitations)
            && $user->canAccessInvitation($invitation);
    }

    public function setPrimary(User $user, Invitation $invitation): bool
    {
        return $user->hasPermission(Permission::SetPrimaryInvitation)
            && $user->canAccessInvitation($invitation);
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->hasPermission(Permission::DeleteInvitations)
            && $user->canAccessInvitation($invitation);
    }

    public function viewGuests(User $user, Invitation $invitation): bool
    {
        return ($user->hasPermission(Permission::ViewGuests) || $user->hasPermission(Permission::ManageGuests))
            && $user->canAccessInvitation($invitation);
    }

    public function manageGuests(User $user, Invitation $invitation): bool
    {
        return $user->hasPermission(Permission::ManageGuests)
            && $user->canAccessInvitation($invitation);
    }

    public function viewRsvps(User $user, Invitation $invitation): bool
    {
        return ($user->hasPermission(Permission::ViewRsvps) || $user->hasPermission(Permission::ModerateRsvps))
            && $user->canAccessInvitation($invitation);
    }

    public function moderateRsvps(User $user, Invitation $invitation): bool
    {
        return $user->hasPermission(Permission::ModerateRsvps)
            && $user->canAccessInvitation($invitation);
    }

    public function exportRsvps(User $user, Invitation $invitation): bool
    {
        return $user->hasPermission(Permission::ExportRsvps)
            && $user->canAccessInvitation($invitation);
    }
}

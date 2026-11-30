<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Invitation;

class UpdateInvitationRequest extends SaveInvitationRequest
{
    protected function ignoredInvitationId(): ?int
    {
        $invitation = $this->route('invitation');

        return $invitation instanceof Invitation ? $invitation->id : null;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

class StoreInvitationRequest extends SaveInvitationRequest
{
    protected function ignoredInvitationId(): ?int
    {
        return null;
    }
}

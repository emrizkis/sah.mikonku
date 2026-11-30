<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface GuestRepositoryContract
{
    /**
     * @return LengthAwarePaginator<int, InvitationGuest>
     */
    public function paginateForInvitation(Invitation $invitation, ?string $search = null, int $perPage = 25): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Invitation $invitation, array $attributes): InvitationGuest;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(InvitationGuest $guest, array $attributes): InvitationGuest;

    public function delete(InvitationGuest $guest): void;
}

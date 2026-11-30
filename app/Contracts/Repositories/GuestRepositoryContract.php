<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface GuestRepositoryContract
{
    /**
     * @return LengthAwarePaginator<int, InvitationGuest>
     */
    public function paginateForInvitation(
        Invitation $invitation,
        ?string $search = null,
        ?int $createdBy = null,
        int $perPage = 25,
    ): LengthAwarePaginator;

    /**
     * @return Collection<int, User>
     */
    public function getCreatorsForInvitation(Invitation $invitation): Collection;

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

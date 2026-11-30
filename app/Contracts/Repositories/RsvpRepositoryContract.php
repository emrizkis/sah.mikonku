<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\DTOs\RsvpSummaryData;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

interface RsvpRepositoryContract
{
    /**
     * @return Collection<int, InvitationRsvp>
     */
    public function getVisibleForInvitation(Invitation $invitation, int $limit = 100): Collection;

    /**
     * @return Collection<int, InvitationRsvp>
     */
    public function getAllForExport(Invitation $invitation): Collection;

    /**
     * @return LazyCollection<int, InvitationRsvp>
     */
    public function lazyAllForExport(Invitation $invitation, int $chunkSize = 500): LazyCollection;

    /**
     * @return LengthAwarePaginator<int, InvitationRsvp>
     */
    public function paginateForInvitation(Invitation $invitation, ?string $attendance = null, int $perPage = 20): LengthAwarePaginator;

    public function summarizeForInvitation(Invitation $invitation): RsvpSummaryData;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Invitation $invitation, array $attributes): InvitationRsvp;

    public function toggleVisibility(InvitationRsvp $rsvp): InvitationRsvp;

    public function delete(InvitationRsvp $rsvp): void;
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\RsvpRepositoryContract;
use App\DTOs\RsvpSubmissionData;
use App\DTOs\RsvpSummaryData;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class RsvpService
{
    public function __construct(
        private readonly RsvpRepositoryContract $rsvps,
        private readonly InvitationCacheService $cache,
    ) {}

    public function submit(Invitation $invitation, RsvpSubmissionData $dto): InvitationRsvp
    {
        $rsvp = $this->rsvps->create($invitation, $dto->toArray());
        $this->cache->forgetPublicWishes($invitation->id);

        return $rsvp;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function listPublicWishes(Invitation $invitation): Collection
    {
        return $this->cache->rememberPublicWishes($invitation, function () use ($invitation): Collection {
            return $this->rsvps->getVisibleForInvitation($invitation)->map(
                fn (InvitationRsvp $rsvp): array => [
                    'id' => $rsvp->ulid,
                    'name' => $rsvp->guest_name,
                    'attendance' => $rsvp->attendance->value,
                    'attendance_label' => $rsvp->attendance->label(),
                    'badge_class' => $rsvp->attendance->cssBadgeClass(),
                    'wishText' => $rsvp->wish_text,
                    'timestamp' => $rsvp->created_at?->getTimestampMs(),
                    'time_human' => $rsvp->created_at?->locale('id')->diffForHumans() ?? 'Baru saja',
                ]
            );
        });
    }

    /**
     * @return LengthAwarePaginator<int, InvitationRsvp>
     */
    public function paginateForAdmin(Invitation $invitation, ?string $attendance = null): LengthAwarePaginator
    {
        return $this->rsvps->paginateForInvitation($invitation, $attendance);
    }

    public function summary(Invitation $invitation): RsvpSummaryData
    {
        return $this->rsvps->summarizeForInvitation($invitation);
    }

    public function toggleVisibility(InvitationRsvp $rsvp): InvitationRsvp
    {
        $updated = $this->rsvps->toggleVisibility($rsvp);
        $this->cache->forgetPublicWishes($updated->invitation_id);

        return $updated;
    }

    public function delete(InvitationRsvp $rsvp): void
    {
        $invitationId = $rsvp->invitation_id;
        $this->rsvps->delete($rsvp);
        $this->cache->forgetPublicWishes($invitationId);
    }
}

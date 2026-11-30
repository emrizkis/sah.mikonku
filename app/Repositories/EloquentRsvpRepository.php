<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\RsvpRepositoryContract;
use App\DTOs\RsvpSummaryData;
use App\Enums\AttendanceStatus;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

class EloquentRsvpRepository implements RsvpRepositoryContract
{
    public function getVisibleForInvitation(Invitation $invitation, int $limit = 100): Collection
    {
        return $invitation->visibleRsvps()
            ->select(['id', 'ulid', 'invitation_id', 'guest_name', 'attendance', 'wish_text', 'created_at'])
            ->limit($limit)
            ->get();
    }

    public function getAllForExport(Invitation $invitation): Collection
    {
        return $invitation->rsvps()
            ->select(['id', 'ulid', 'invitation_id', 'guest_name', 'attendance', 'wish_text', 'created_at'])
            ->get();
    }

    public function lazyAllForExport(Invitation $invitation, int $chunkSize = 500): LazyCollection
    {
        return InvitationRsvp::query()
            ->where('invitation_id', $invitation->id)
            ->select(['id', 'guest_name', 'attendance', 'wish_text', 'created_at'])
            ->lazyByIdDesc($chunkSize);
    }

    public function paginateForInvitation(Invitation $invitation, ?string $attendance = null, int $perPage = 20): LengthAwarePaginator
    {
        $validStatus = AttendanceStatus::tryFrom((string) $attendance);

        return $invitation->rsvps()
            ->select(['id', 'ulid', 'invitation_id', 'guest_name', 'attendance', 'wish_text', 'is_visible', 'created_at'])
            ->when($validStatus !== null, fn ($query) => $query->where('attendance', $validStatus->value))
            ->paginate($perPage)
            ->withQueryString();
    }

    public function summarizeForInvitation(Invitation $invitation): RsvpSummaryData
    {
        $counts = $invitation->rsvps()
            ->reorder()
            ->selectRaw('attendance, COUNT(*) as aggregate')
            ->groupBy('attendance')
            ->pluck('aggregate', 'attendance');

        $hadir = (int) ($counts[AttendanceStatus::Hadir->value] ?? 0);
        $tidak = (int) ($counts[AttendanceStatus::Tidak->value] ?? 0);
        $ragu = (int) ($counts[AttendanceStatus::Ragu->value] ?? 0);

        return new RsvpSummaryData(
            total: $hadir + $tidak + $ragu,
            hadir: $hadir,
            tidak: $tidak,
            ragu: $ragu,
        );
    }

    public function create(Invitation $invitation, array $attributes): InvitationRsvp
    {
        return $invitation->rsvps()->create($attributes);
    }

    public function toggleVisibility(InvitationRsvp $rsvp): InvitationRsvp
    {
        $rsvp->update(['is_visible' => ! $rsvp->is_visible]);

        return $rsvp->refresh();
    }

    public function delete(InvitationRsvp $rsvp): void
    {
        $rsvp->delete();
    }
}

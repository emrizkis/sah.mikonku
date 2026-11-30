<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\GuestRepositoryContract;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentGuestRepository implements GuestRepositoryContract
{
    public function paginateForInvitation(
        Invitation $invitation,
        ?string $search = null,
        ?int $createdBy = null,
        int $perPage = 25,
    ): LengthAwarePaginator {
        $cleanSearch = $this->escapeLikeTerm($search);

        return $invitation->guests()
            ->select(['id', 'ulid', 'invitation_id', 'name', 'phone', 'group_label', 'is_sent', 'created_by', 'created_at'])
            ->with(['creator' => fn ($query) => $query->without('role')->select(['id', 'ulid', 'name'])])
            ->when($createdBy !== null, fn ($query) => $query->where('created_by', $createdBy))
            ->when($cleanSearch !== null, function ($query) use ($cleanSearch): void {
                $pattern = "%{$cleanSearch}%";
                $query->where(function ($sub) use ($pattern): void {
                    $sub->where('name', 'like', $pattern)
                        ->orWhere('group_label', 'like', $pattern)
                        ->orWhere('phone', 'like', $pattern);
                });
            })
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getCreatorsForInvitation(Invitation $invitation): Collection
    {
        $creatorIds = InvitationGuest::query()
            ->where('invitation_id', $invitation->id)
            ->whereNotNull('created_by')
            ->distinct()
            ->pluck('created_by');

        if ($creatorIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->without('role')
            ->whereIn('id', $creatorIds)
            ->orderBy('name')
            ->get(['id', 'ulid', 'name']);
    }

    public function create(Invitation $invitation, array $attributes): InvitationGuest
    {
        return $invitation->guests()->create($attributes);
    }

    public function update(InvitationGuest $guest, array $attributes): InvitationGuest
    {
        $guest->update($attributes);

        return $guest->refresh();
    }

    public function delete(InvitationGuest $guest): void
    {
        $guest->delete();
    }

    private function escapeLikeTerm(?string $search): ?string
    {
        if ($search === null) {
            return null;
        }

        $trimmed = mb_substr(trim($search), 0, 100);
        if ($trimmed === '') {
            return null;
        }

        return addcslashes($trimmed, '%_\\');
    }
}

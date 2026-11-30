<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\GuestRepositoryContract;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentGuestRepository implements GuestRepositoryContract
{
    public function paginateForInvitation(Invitation $invitation, ?string $search = null, int $perPage = 25): LengthAwarePaginator
    {
        $cleanSearch = $this->escapeLikeTerm($search);

        return $invitation->guests()
            ->select(['id', 'ulid', 'invitation_id', 'name', 'phone', 'group_label', 'is_sent', 'created_at'])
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

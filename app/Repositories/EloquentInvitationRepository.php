<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\InvitationRepositoryContract;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentInvitationRepository implements InvitationRepositoryContract
{
    /**
     * @var array<int, string>
     */
    private const PUBLIC_RELATIONS = [
        'events:id,invitation_id,title,event_date_label,time_label,location_label,sort_order',
        'coHosts:id,invitation_id,name,role_title,sort_order',
        'bankAccounts:id,invitation_id,bank_name,account_number,account_holder,logo_path,sort_order',
    ];

    public function paginateForAdmin(int $perPage = 15, ?string $search = null, ?User $forUser = null): LengthAwarePaginator
    {
        $cleanSearch = $this->escapeLikeTerm($search);

        return Invitation::query()
            ->select(['id', 'ulid', 'slug', 'title', 'status', 'is_primary', 'groom_short_name', 'bride_short_name', 'updated_at'])
            ->withCount(['rsvps', 'guests'])
            ->when(
                $forUser !== null && ! $forUser->isSuperAdmin() && $forUser->restrict_to_assigned_invitations,
                fn ($query) => $query->whereIn('id', $forUser->assignedInvitationIds())
            )
            ->when($cleanSearch !== null, function ($query) use ($cleanSearch): void {
                $pattern = "%{$cleanSearch}%";
                $query->where(function ($sub) use ($pattern): void {
                    $sub->where('title', 'like', $pattern)
                        ->orWhere('slug', 'like', $pattern)
                        ->orWhere('groom_full_name', 'like', $pattern)
                        ->orWhere('bride_full_name', 'like', $pattern);
                });
            })
            ->orderByDesc('is_primary')
            ->latest('updated_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function allForSelect(): Collection
    {
        return Invitation::query()
            ->orderByDesc('is_primary')
            ->orderBy('title')
            ->get(['id', 'slug', 'title', 'status', 'is_primary']);
    }

    public function findById(int $id): ?Invitation
    {
        return Invitation::query()
            ->with(self::PUBLIC_RELATIONS)
            ->find($id);
    }

    public function findPublishedBySlug(string $slug): ?Invitation
    {
        return Invitation::query()
            ->published()
            ->with(self::PUBLIC_RELATIONS)
            ->where('slug', $slug)
            ->first();
    }

    public function findPublishedPrimary(): ?Invitation
    {
        return Invitation::query()
            ->published()
            ->with(self::PUBLIC_RELATIONS)
            ->where('is_primary', true)
            ->first()
            ?? Invitation::query()
                ->published()
                ->with(self::PUBLIC_RELATIONS)
                ->oldest('id')
                ->first();
    }

    public function create(array $attributes): Invitation
    {
        return Invitation::query()->create($attributes);
    }

    public function update(Invitation $invitation, array $attributes): Invitation
    {
        $invitation->update($attributes);

        return $invitation->refresh();
    }

    public function clearPrimaryExcept(?int $excludeId = null): void
    {
        Invitation::query()
            ->where('is_primary', true)
            ->when($excludeId !== null, fn ($query) => $query->whereKeyNot($excludeId))
            ->update(['is_primary' => false]);
    }

    public function delete(Invitation $invitation): void
    {
        $invitation->delete();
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

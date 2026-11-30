<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface InvitationRepositoryContract
{
    /**
     * @return LengthAwarePaginator<int, Invitation>
     */
    public function paginateForAdmin(int $perPage = 15, ?string $search = null, ?User $forUser = null): LengthAwarePaginator;

    /**
     * @return Collection<int, Invitation>
     */
    public function allForSelect(): Collection;

    public function findById(int $id): ?Invitation;

    public function findPublishedBySlug(string $slug): ?Invitation;

    public function findPublishedPrimary(): ?Invitation;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Invitation;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Invitation $invitation, array $attributes): Invitation;

    public function clearPrimaryExcept(?int $excludeId = null): void;

    public function delete(Invitation $invitation): void;
}

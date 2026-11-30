<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\GuestRepositoryContract;
use App\DTOs\GuestData;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GuestService
{
    public function __construct(
        private readonly GuestRepositoryContract $guests,
    ) {}

    /**
     * @return LengthAwarePaginator<int, InvitationGuest>
     */
    public function paginate(Invitation $invitation, ?string $search = null, ?int $createdBy = null): LengthAwarePaginator
    {
        return $this->guests->paginateForInvitation($invitation, $search, $createdBy);
    }

    /**
     * @return Collection<int, User>
     */
    public function listCreators(Invitation $invitation): Collection
    {
        return $this->guests->getCreatorsForInvitation($invitation);
    }

    public function add(Invitation $invitation, GuestData $dto): InvitationGuest
    {
        return $this->guests->create($invitation, $dto->toArray());
    }

    public function bulkImport(
        Invitation $invitation,
        string $rawNames,
        ?string $groupLabel = null,
        ?int $createdBy = null,
    ): int {
        $lines = preg_split('/\r\n|\r|\n/', $rawNames) ?: [];
        $count = 0;

        DB::transaction(function () use ($invitation, $lines, $groupLabel, $createdBy, &$count): void {
            foreach ($lines as $line) {
                $clean = trim($line);
                if ($clean === '') {
                    continue;
                }

                $parts = array_map('trim', explode('|', $clean, 2));
                $dto = new GuestData(
                    name: $parts[0],
                    phone: $parts[1] ?? null,
                    groupLabel: $groupLabel,
                    createdBy: $createdBy,
                );

                $this->guests->create($invitation, $dto->toArray());
                $count++;
            }
        });

        return $count;
    }

    public function toggleSent(InvitationGuest $guest): InvitationGuest
    {
        return $this->guests->update($guest, ['is_sent' => ! $guest->is_sent]);
    }

    public function delete(InvitationGuest $guest): void
    {
        $this->guests->delete($guest);
    }
}

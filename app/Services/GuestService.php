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
        ?string $namePrefix = null,
        ?string $nameSuffix = null,
    ): int {
        $lines = preg_split('/\r\n|\r|\n/', $rawNames) ?: [];
        $count = 0;

        $prefix = $namePrefix !== null ? trim($namePrefix) : '';
        $suffix = $nameSuffix !== null ? trim($nameSuffix) : '';
        $defaultGroup = $groupLabel !== null && trim($groupLabel) !== '' ? trim($groupLabel) : null;

        DB::transaction(function () use ($invitation, $lines, $defaultGroup, $createdBy, $prefix, $suffix, &$count): void {
            foreach ($lines as $line) {
                $clean = trim($line);
                if ($clean === '') {
                    continue;
                }

                // Supports: "Nama", "Nama | 08xxx", or "Nama | 08xxx | Grup"
                $parts = array_map('trim', explode('|', $clean, 3));
                $baseName = $parts[0];
                if ($baseName === '') {
                    continue;
                }

                $fullName = $this->applyNameAffixes($baseName, $prefix, $suffix);
                $rowGroup = isset($parts[2]) && $parts[2] !== '' ? $parts[2] : $defaultGroup;

                $dto = new GuestData(
                    name: $fullName,
                    phone: $parts[1] ?? null,
                    groupLabel: $rowGroup,
                    createdBy: $createdBy,
                );

                $this->guests->create($invitation, $dto->toArray());
                $count++;
            }
        });

        return $count;
    }

    private function applyNameAffixes(string $name, string $prefix, string $suffix): string
    {
        $result = trim($name);

        if ($prefix !== '' && ! str_starts_with(mb_strtolower($result), mb_strtolower($prefix).' ')) {
            $result = "{$prefix} {$result}";
        }

        if ($suffix !== '' && ! str_ends_with(mb_strtolower($result), ' '.mb_strtolower($suffix))) {
            $result = "{$result} {$suffix}";
        }

        return $result;
    }

    public function toggleSent(InvitationGuest $guest): InvitationGuest
    {
        return $this->guests->update($guest, ['is_sent' => ! $guest->is_sent]);
    }

    public function setSent(InvitationGuest $guest, bool $isSent): InvitationGuest
    {
        if ($guest->is_sent === $isSent) {
            return $guest;
        }

        return $this->guests->update($guest, ['is_sent' => $isSent]);
    }

    public function delete(InvitationGuest $guest): void
    {
        $this->guests->delete($guest);
    }
}

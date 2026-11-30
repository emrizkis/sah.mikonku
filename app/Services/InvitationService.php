<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\InvitationRepositoryContract;
use App\Contracts\Services\MediaStorageContract;
use App\Models\Invitation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationService
{
    public function __construct(
        private readonly InvitationRepositoryContract $invitations,
        private readonly MediaStorageContract $media,
        private readonly InvitationCacheService $cache,
    ) {}

    public function findPublishedPrimary(): ?Invitation
    {
        return $this->cache->rememberPrimary(
            fn (): ?Invitation => $this->invitations->findPublishedPrimary()
        );
    }

    public function findPublishedBySlug(string $slug): ?Invitation
    {
        return $this->cache->rememberBySlug(
            $slug,
            fn (): ?Invitation => $this->invitations->findPublishedBySlug($slug)
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, UploadedFile|null>  $files
     * @param  array<string, array<int, array<string, mixed>>>  $sections
     */
    public function create(array $attributes, array $files = [], array $sections = []): Invitation
    {
        $invitation = DB::transaction(function () use ($attributes, $files, $sections): Invitation {
            $payload = $this->preparePayload($attributes, $files);

            if ((bool) ($payload['is_primary'] ?? false)) {
                $this->invitations->clearPrimaryExcept();
            }

            $invitation = $this->invitations->create($payload);
            $this->syncSections($invitation, $sections);

            return $invitation->load(['events', 'coHosts', 'bankAccounts']);
        });

        $this->cache->forgetInvitation($invitation);

        return $invitation;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, UploadedFile|null>  $files
     * @param  array<string, array<int, array<string, mixed>>>  $sections
     */
    public function update(Invitation $invitation, array $attributes, array $files = [], array $sections = []): Invitation
    {
        $previousSlug = $invitation->slug;

        $updated = DB::transaction(function () use ($invitation, $attributes, $files, $sections): Invitation {
            $payload = $this->preparePayload($attributes, $files, $invitation);

            if ((bool) ($payload['is_primary'] ?? false)) {
                $this->invitations->clearPrimaryExcept($invitation->id);
            }

            $updated = $this->invitations->update($invitation, $payload);
            $this->syncSections($updated, $sections);

            return $updated->load(['events', 'coHosts', 'bankAccounts']);
        });

        $this->cache->forgetInvitation($updated, $previousSlug);

        return $updated;
    }

    public function setPrimary(Invitation $invitation): Invitation
    {
        $updated = DB::transaction(function () use ($invitation): Invitation {
            $this->invitations->clearPrimaryExcept($invitation->id);

            return $this->invitations->update($invitation, ['is_primary' => true]);
        });

        $this->cache->forgetInvitation($updated);

        return $updated;
    }

    public function delete(Invitation $invitation): void
    {
        $this->invitations->delete($invitation);
        $this->cache->forgetInvitation($invitation);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, UploadedFile|null>  $files
     * @return array<string, mixed>
     */
    private function preparePayload(array $attributes, array $files, ?Invitation $existing = null): array
    {
        $slugSource = (string) ($attributes['slug'] ?? ($attributes['groom_short_name'].'-'.$attributes['bride_short_name']));
        $attributes['slug'] = Str::slug($slugSource);

        $fileMap = [
            'background_image' => ['column' => 'background_image_path', 'dir' => 'images/backgrounds'],
            'og_image' => ['column' => 'og_image_path', 'dir' => 'images/og'],
            'groom_photo' => ['column' => 'groom_photo_path', 'dir' => 'images/couples'],
            'bride_photo' => ['column' => 'bride_photo_path', 'dir' => 'images/couples'],
            'music_file' => ['column' => 'music_path', 'dir' => 'audio'],
        ];

        foreach ($fileMap as $inputKey => $meta) {
            $column = $meta['column'];
            $removeKey = "remove_{$inputKey}";

            if (! empty($attributes[$removeKey])) {
                $this->media->deleteIfLocal($existing?->{$column});
                $attributes[$column] = null;
            }

            if (isset($files[$inputKey]) && $files[$inputKey] instanceof UploadedFile) {
                $attributes[$column] = $this->media->store(
                    $files[$inputKey],
                    $meta['dir'],
                    $existing?->{$column},
                );
            } elseif (array_key_exists("{$column}_url", $attributes) && trim((string) $attributes["{$column}_url"]) !== '') {
                $attributes[$column] = trim((string) $attributes["{$column}_url"]);
            }

            unset($attributes[$inputKey], $attributes[$removeKey], $attributes["{$column}_url"]);
        }

        return $attributes;
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $sections
     */
    private function syncSections(Invitation $invitation, array $sections): void
    {
        if (array_key_exists('events', $sections)) {
            $invitation->events()->delete();
            $rows = [];
            foreach ($sections['events'] as $index => $event) {
                $title = trim((string) ($event['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $rows[] = [
                    'title' => $title,
                    'event_date_label' => trim((string) ($event['event_date_label'] ?? '')),
                    'time_label' => trim((string) ($event['time_label'] ?? '')),
                    'location_label' => ($loc = trim((string) ($event['location_label'] ?? ''))) !== '' ? $loc : null,
                    'sort_order' => $index + 1,
                ];
            }
            if ($rows !== []) {
                $invitation->events()->createMany($rows);
            }
        }

        if (array_key_exists('co_hosts', $sections)) {
            $invitation->coHosts()->delete();
            $rows = [];
            foreach ($sections['co_hosts'] as $index => $host) {
                $name = trim((string) ($host['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $rows[] = [
                    'name' => $name,
                    'role_title' => ($role = trim((string) ($host['role_title'] ?? ''))) !== '' ? $role : null,
                    'sort_order' => $index + 1,
                ];
            }
            if ($rows !== []) {
                $invitation->coHosts()->createMany($rows);
            }
        }

        if (array_key_exists('bank_accounts', $sections)) {
            $ownedLogos = $invitation->bankAccounts()->pluck('logo_path')->filter()->all();
            $invitation->bankAccounts()->delete();

            $rows = [];
            foreach ($sections['bank_accounts'] as $index => $account) {
                $bankName = trim((string) ($account['bank_name'] ?? ''));
                $accountNumber = trim((string) ($account['account_number'] ?? ''));
                if ($bankName === '' || $accountNumber === '') {
                    continue;
                }

                $logoPath = ($existingLogo = trim((string) ($account['logo_path'] ?? ''))) !== '' ? $existingLogo : null;
                if (isset($account['logo_file']) && $account['logo_file'] instanceof UploadedFile) {
                    $deletableLogo = ($logoPath !== null && in_array($logoPath, $ownedLogos, true)) ? $logoPath : null;
                    $logoPath = $this->media->store($account['logo_file'], 'images/banks', $deletableLogo);
                }

                $rows[] = [
                    'bank_name' => $bankName,
                    'account_number' => $accountNumber,
                    'account_holder' => trim((string) ($account['account_holder'] ?? '')),
                    'logo_path' => $logoPath,
                    'sort_order' => $index + 1,
                ];
            }
            if ($rows !== []) {
                $invitation->bankAccounts()->createMany($rows);
            }
        }
    }
}

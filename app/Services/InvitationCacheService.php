<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invitation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class InvitationCacheService
{
    private const INVITATION_TTL_SECONDS = 600;

    private const WISHES_TTL_SECONDS = 300;

    /**
     * @param  callable(): ?Invitation  $resolver
     */
    public function rememberPrimary(callable $resolver): ?Invitation
    {
        $cached = Cache::get($this->primaryKey());
        if ($cached instanceof Invitation) {
            return $cached;
        }

        $invitation = $resolver();
        if ($invitation instanceof Invitation) {
            Cache::put($this->primaryKey(), $invitation, self::INVITATION_TTL_SECONDS);
        }

        return $invitation;
    }

    /**
     * Only caches existing published invitations so random 404 slugs cannot flood the cache store.
     *
     * @param  callable(): ?Invitation  $resolver
     */
    public function rememberBySlug(string $slug, callable $resolver): ?Invitation
    {
        $key = $this->slugKey($slug);
        $cached = Cache::get($key);
        if ($cached instanceof Invitation) {
            return $cached;
        }

        $invitation = $resolver();
        if ($invitation instanceof Invitation) {
            Cache::put($key, $invitation, self::INVITATION_TTL_SECONDS);
        }

        return $invitation;
    }

    /**
     * @param  callable(): Collection<int, array<string, mixed>>  $resolver
     * @return Collection<int, array<string, mixed>>
     */
    public function rememberPublicWishes(Invitation $invitation, callable $resolver): Collection
    {
        /** @var Collection<int, array<string, mixed>> */
        return Cache::remember(
            $this->wishesKey($invitation->id),
            self::WISHES_TTL_SECONDS,
            $resolver,
        );
    }

    public function forgetInvitation(Invitation $invitation, ?string $previousSlug = null): void
    {
        Cache::forget($this->primaryKey());
        Cache::forget($this->slugKey($invitation->slug));
        Cache::forget($this->wishesKey($invitation->id));

        if ($previousSlug !== null && $previousSlug !== $invitation->slug) {
            Cache::forget($this->slugKey($previousSlug));
        }
    }

    public function forgetPublicWishes(int $invitationId): void
    {
        Cache::forget($this->wishesKey($invitationId));
    }

    private function primaryKey(): string
    {
        return 'wedding:invitation:primary';
    }

    private function slugKey(string $slug): string
    {
        return 'wedding:invitation:slug:'.strtolower($slug);
    }

    private function wishesKey(int $invitationId): string
    {
        return "wedding:invitation:{$invitationId}:public_wishes";
    }
}

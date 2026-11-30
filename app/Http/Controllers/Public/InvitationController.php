<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Contracts\Services\MediaStorageContract;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\InvitationService;
use App\Services\InvitationUrlBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        private readonly InvitationService $invitations,
        private readonly MediaStorageContract $media,
        private readonly InvitationUrlBuilder $urls,
    ) {}

    public function showPrimary(Request $request): View
    {
        $invitation = $this->invitations->findPublishedPrimary();

        if ($invitation === null) {
            abort(404, 'Belum ada undangan yang dipublikasikan.');
        }

        return $this->renderInvitation($request, $invitation);
    }

    public function show(Request $request, string $slug): View
    {
        $invitation = $this->invitations->findPublishedBySlug($slug);

        if ($invitation === null) {
            abort(404, 'Undangan tidak ditemukan.');
        }

        return $this->renderInvitation($request, $invitation);
    }

    private function renderInvitation(Request $request, Invitation $invitation): View
    {
        $guestName = mb_substr(trim(strip_tags((string) $request->query('to', ''))), 0, 120);

        return view('public.invitation', [
            'invitation' => $invitation,
            'guestName' => $guestName !== '' ? $guestName : 'Tamu Undangan',
            'prefillGuestName' => $guestName,
            'primaryColor' => $this->safeHexColor($invitation->primary_color, '#5d6d53'),
            'accentColor' => $this->safeHexColor($invitation->accent_color, '#d4af37'),
            'backgroundColor' => $this->safeHexColor($invitation->background_color, '#e9ece6'),
            'backgroundImageUrl' => $this->safeCssUrl($this->media->url($invitation->background_image_path)),
            'ogImageUrl' => $this->media->absoluteUrl($invitation->og_image_path ?? $invitation->background_image_path),
            'musicUrl' => $this->media->url($invitation->music_path),
            'groomPhotoUrl' => $this->media->url($invitation->groom_photo_path),
            'bridePhotoUrl' => $this->media->url($invitation->bride_photo_path),
            'canonicalUrl' => $this->urls->publicUrl($invitation, useRootIfPrimary: true),
            'media' => $this->media,
        ]);
    }

    private function safeHexColor(?string $color, string $fallback): string
    {
        if ($color !== null && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1) {
            return $color;
        }

        return $fallback;
    }

    private function safeCssUrl(?string $url): ?string
    {
        if ($url === null || preg_match('/[\'"()\r\n\\\\]/', $url) === 1) {
            return null;
        }

        return $url;
    }
}

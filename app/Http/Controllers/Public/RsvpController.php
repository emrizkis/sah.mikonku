<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreRsvpRequest;
use App\Services\InvitationService;
use App\Services\RsvpService;
use Illuminate\Http\JsonResponse;

class RsvpController extends Controller
{
    public function __construct(
        private readonly InvitationService $invitations,
        private readonly RsvpService $rsvps,
    ) {}

    public function index(string $slug): JsonResponse
    {
        $invitation = $this->invitations->findPublishedBySlug($slug);

        if ($invitation === null) {
            return response()->json(['message' => 'Undangan tidak ditemukan.'], 404);
        }

        return response()->json([
            'data' => $this->rsvps->listPublicWishes($invitation)->values(),
        ]);
    }

    public function store(StoreRsvpRequest $request, string $slug): JsonResponse
    {
        $invitation = $this->invitations->findPublishedBySlug($slug);

        if ($invitation === null || ! $invitation->rsvp_enabled) {
            return response()->json(['message' => 'RSVP tidak tersedia untuk undangan ini.'], 404);
        }

        $rsvp = $this->rsvps->submit($invitation, $request->toDto());

        return response()->json([
            'message' => 'Terima kasih atas doa dan konfirmasi kehadiran Anda!',
            'data' => [
                'id' => $rsvp->ulid,
                'name' => $rsvp->guest_name,
                'attendance' => $rsvp->attendance->value,
                'attendance_label' => $rsvp->attendance->label(),
                'badge_class' => $rsvp->attendance->cssBadgeClass(),
                'wishText' => $rsvp->wish_text,
                'timestamp' => $rsvp->created_at?->getTimestampMs(),
                'time_human' => 'Baru saja',
            ],
        ], 201);
    }
}

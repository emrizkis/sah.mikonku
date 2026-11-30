<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\InvitationStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use App\Models\User;
use App\Services\InvitationUrlBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly InvitationUrlBuilder $urls,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isScoped = ! $user->isSuperAdmin() && $user->restrict_to_assigned_invitations;
        $allowedIds = $isScoped ? $user->assignedInvitationIds() : null;

        $invitationAgg = Invitation::query()
            ->when($isScoped, fn ($q) => $q->whereIn('id', $allowedIds))
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published', [
                InvitationStatus::Published->value,
            ])
            ->first();

        $rsvpAgg = InvitationRsvp::query()
            ->when($isScoped, fn ($q) => $q->whereIn('invitation_id', $allowedIds))
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN attendance = ? THEN 1 ELSE 0 END) as hadir', [
                AttendanceStatus::Hadir->value,
            ])
            ->first();

        $stats = [
            'total_invitations' => (int) ($invitationAgg?->getAttribute('total') ?? 0),
            'published_invitations' => (int) ($invitationAgg?->getAttribute('published') ?? 0),
            'total_rsvps' => (int) ($rsvpAgg?->getAttribute('total') ?? 0),
            'total_hadir' => (int) ($rsvpAgg?->getAttribute('hadir') ?? 0),
            'total_guests' => InvitationGuest::query()
                ->when($isScoped, fn ($q) => $q->whereIn('invitation_id', $allowedIds))
                ->count(),
        ];

        $invitations = $user->hasPermission(Permission::ViewInvitations)
            ? Invitation::query()
                ->select(['id', 'ulid', 'slug', 'title', 'status', 'is_primary', 'groom_short_name', 'bride_short_name', 'updated_at'])
                ->when($isScoped, fn ($q) => $q->whereIn('id', $allowedIds))
                ->withCount(['rsvps', 'guests'])
                ->orderByDesc('is_primary')
                ->latest('updated_at')
                ->limit(6)
                ->get()
            : collect();

        $recentRsvps = ($user->hasPermission(Permission::ViewRsvps) || $user->hasPermission(Permission::ModerateRsvps))
            ? InvitationRsvp::query()
                ->select(['id', 'ulid', 'invitation_id', 'guest_name', 'attendance', 'wish_text', 'created_at'])
                ->when($isScoped, fn ($q) => $q->whereIn('invitation_id', $allowedIds))
                ->with('invitation:id,slug,title,groom_short_name,bride_short_name')
                ->latest('created_at')
                ->limit(8)
                ->get()
            : collect();

        return view('admin.dashboard', [
            'stats' => $stats,
            'invitations' => $invitations,
            'recentRsvps' => $recentRsvps,
            'urls' => $this->urls,
        ]);
    }
}

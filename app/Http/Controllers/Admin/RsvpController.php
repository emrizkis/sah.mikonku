<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\Services\RsvpExporterContract;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use App\Services\RsvpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RsvpController extends Controller
{
    public function __construct(
        private readonly RsvpService $service,
        private readonly RsvpExporterContract $exporter,
    ) {}

    public function index(Request $request, Invitation $invitation): View
    {
        Gate::authorize('viewRsvps', $invitation);

        $attendance = $request->string('attendance')->toString();

        return view('admin.rsvps.index', [
            'invitation' => $invitation,
            'rsvps' => $this->service->paginateForAdmin($invitation, $attendance),
            'summary' => $this->service->summary($invitation),
            'attendanceFilter' => $attendance,
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function toggleVisibility(Invitation $invitation, InvitationRsvp $rsvp): RedirectResponse
    {
        Gate::authorize('moderateRsvps', $invitation);
        abort_unless($rsvp->invitation_id === $invitation->id, 404);

        $updated = $this->service->toggleVisibility($rsvp);
        $state = $updated->is_visible ? 'ditampilkan' : 'disembunyikan';

        return back()->with('status', "Ucapan dari \"{$updated->guest_name}\" sekarang {$state}.");
    }

    public function destroy(Invitation $invitation, InvitationRsvp $rsvp): RedirectResponse
    {
        Gate::authorize('moderateRsvps', $invitation);
        abort_unless($rsvp->invitation_id === $invitation->id, 404);

        $name = $rsvp->guest_name;
        $this->service->delete($rsvp);

        return back()->with('status', "RSVP dari \"{$name}\" berhasil dihapus.");
    }

    public function export(Invitation $invitation): BinaryFileResponse
    {
        Gate::authorize('exportRsvps', $invitation);

        return $this->exporter->export($invitation);
    }
}

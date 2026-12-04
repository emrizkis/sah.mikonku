<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkImportGuestsRequest;
use App\Http\Requests\Admin\StoreGuestRequest;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\User;
use App\Services\GuestService;
use App\Services\InvitationUrlBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function __construct(
        private readonly GuestService $service,
        private readonly InvitationUrlBuilder $urls,
    ) {}

    public function index(Request $request, Invitation $invitation): View
    {
        Gate::authorize('viewGuests', $invitation);

        $invitation->loadMissing('events');
        $search = $request->string('q')->toString();
        $creatorUlid = $request->string('created_by')->trim()->toString();

        $creators = $this->service->listCreators($invitation);
        $selectedCreator = $creatorUlid !== ''
            ? $creators->firstWhere('ulid', $creatorUlid)
            : null;

        // If filter ULID doesn't match any creator of this invitation, fallback to querying users cleanly
        $createdById = $selectedCreator?->id;
        if ($creatorUlid !== '' && $createdById === null) {
            $createdById = User::query()->without('role')->where('ulid', $creatorUlid)->value('id') ?? -1;
        }

        return view('admin.guests.index', [
            'invitation' => $invitation,
            'guests' => $this->service->paginate($invitation, $search, $createdById),
            'creators' => $creators,
            'creatorFilter' => $creatorUlid,
            'search' => $search,
            'urls' => $this->urls,
            'sampleWaMessage' => $this->urls->whatsappMessage($invitation, 'Keluarga Besar Tamu Undangan'),
        ]);
    }

    public function store(StoreGuestRequest $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('manageGuests', $invitation);

        $guest = $this->service->add($invitation, $request->toDto());

        return back()->with('status', "Tamu \"{$guest->name}\" berhasil ditambahkan.");
    }

    public function bulkImport(BulkImportGuestsRequest $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('manageGuests', $invitation);

        $count = $this->service->bulkImport(
            invitation: $invitation,
            rawNames: (string) $request->validated('raw_names'),
            groupLabel: $request->validated('group_label'),
            createdBy: $request->user()?->id,
            namePrefix: $request->validated('name_prefix'),
            nameSuffix: $request->validated('name_suffix'),
        );

        return back()->with('status', "{$count} tamu berhasil diimpor.");
    }

    public function toggleSent(Request $request, Invitation $invitation, InvitationGuest $guest): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageGuests', $invitation);
        abort_unless($guest->invitation_id === $invitation->id, 404);

        $updated = $request->has('is_sent')
            ? $this->service->setSent($guest, $request->boolean('is_sent'))
            : $this->service->toggleSent($guest);
        $message = $updated->is_sent
            ? "Tamu \"{$updated->name}\" ditandai sudah dikirim."
            : "Status kirim tamu \"{$updated->name}\" diubah menjadi belum dikirim.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data' => [
                    'id' => $updated->ulid,
                    'is_sent' => (bool) $updated->is_sent,
                ],
            ]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        Gate::authorize('manageGuests', $invitation);
        abort_unless($guest->invitation_id === $invitation->id, 404);

        $name = $guest->name;
        $this->service->delete($guest);

        return back()->with('status', "Tamu \"{$name}\" berhasil dihapus.");
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\Repositories\InvitationRepositoryContract;
use App\Contracts\Services\MediaStorageContract;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInvitationRequest;
use App\Http\Requests\Admin\UpdateInvitationRequest;
use App\Models\Invitation;
use App\Services\InvitationService;
use App\Services\InvitationUrlBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        private readonly InvitationRepositoryContract $repository,
        private readonly InvitationService $service,
        private readonly MediaStorageContract $media,
        private readonly InvitationUrlBuilder $urls,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invitation::class);

        $search = $request->string('q')->toString();
        $invitations = $this->repository->paginateForAdmin(15, $search, $request->user());

        return view('admin.invitations.index', [
            'invitations' => $invitations,
            'search' => $search,
            'urls' => $this->urls,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Invitation::class);

        $invitation = new Invitation([
            'status' => InvitationStatus::Published,
            'primary_color' => config('wedding.defaults.primary_color'),
            'accent_color' => config('wedding.defaults.accent_color'),
            'background_color' => config('wedding.defaults.background_color'),
            'cover_subtitle' => 'THE WEDDING OF',
            'cover_button_text' => 'Buka Undangan',
            'music_autoplay' => true,
            'gift_enabled' => true,
            'gift_title' => 'Wedding Gift',
            'gift_description' => 'Doa restu Anda merupakan karunia yang sangat berarti bagi kami. Namun jika memberi adalah ungkapan tanda kasih, Anda dapat memberi kado secara cashless.',
            'rsvp_enabled' => true,
            'rsvp_description' => 'Mohon bantu kami mempersiapkan segalanya lebih baik dengan mengisi form kehadiran di bawah ini:',
            'closing_title' => 'Terima Kasih',
            'closing_text' => "Merupakan suatu kebahagiaan dan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan do'a restu.",
            'closing_greeting' => "Wassalamu'alaikum Warahmatullahi Wabarakatuh",
            'closing_signature_label' => 'Kami yang berbahagia,',
        ]);

        return view('admin.invitations.form', [
            'invitation' => $invitation,
            'statuses' => InvitationStatus::cases(),
            'media' => $this->media,
            'urls' => $this->urls,
            'isEdit' => false,
        ]);
    }

    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Invitation::class);

        $invitation = $this->service->create(
            attributes: $request->invitationAttributes(),
            files: $request->uploadedMediaFiles(),
            sections: $request->sectionCollections(),
        );

        return redirect()
            ->route('admin.invitations.edit', $invitation)
            ->with('status', "Undangan \"{$invitation->title}\" berhasil dibuat.");
    }

    public function edit(Invitation $invitation): View
    {
        Gate::authorize('update', $invitation);

        $invitation->load(['events', 'coHosts', 'bankAccounts']);

        return view('admin.invitations.form', [
            'invitation' => $invitation,
            'statuses' => InvitationStatus::cases(),
            'media' => $this->media,
            'urls' => $this->urls,
            'isEdit' => true,
        ]);
    }

    public function update(UpdateInvitationRequest $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);

        $updated = $this->service->update(
            invitation: $invitation,
            attributes: $request->invitationAttributes(),
            files: $request->uploadedMediaFiles(),
            sections: $request->sectionCollections(),
        );

        return redirect()
            ->route('admin.invitations.edit', $updated)
            ->with('status', "Konfigurasi undangan \"{$updated->title}\" berhasil diperbarui.");
    }

    public function setPrimary(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('setPrimary', $invitation);

        $this->service->setPrimary($invitation);

        return back()->with('status', "\"{$invitation->title}\" sekarang menjadi undangan utama di root domain.");
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $title = $invitation->title;
        $this->service->delete($invitation);

        return redirect()
            ->route('admin.invitations.index')
            ->with('status', "Undangan \"{$title}\" berhasil dihapus.");
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private string $adminHost = 'http://mikonku.test';

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $response = $this->get("{$this->adminHost}/");

        $response->assertRedirect("{$this->adminHost}/login");
    }

    public function test_non_admin_user_receives_forbidden(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($regularUser)->get("{$this->adminHost}/");

        $response->assertForbidden();
    }

    public function test_admin_can_create_invitation_with_uploads_and_nested_sections(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post("{$this->adminHost}/invitations", [
            'slug' => 'doni-maya',
            'title' => 'Undangan Pernikahan Doni & Maya',
            'status' => InvitationStatus::Published->value,
            'is_primary' => true,
            'primary_color' => '#5d6d53',
            'accent_color' => '#d4af37',
            'background_color' => '#e9ece6',
            'cover_subtitle' => 'THE WEDDING OF',
            'cover_button_text' => 'Buka Undangan',
            'groom_short_name' => 'Doni',
            'groom_full_name' => 'Doni Saputra',
            'bride_short_name' => 'Maya',
            'bride_full_name' => 'Maya Kartika',
            'music_autoplay' => true,
            'gift_enabled' => true,
            'rsvp_enabled' => true,
            'background_image' => UploadedFile::fake()->image('bg.jpg', 800, 600),
            'music_file' => UploadedFile::fake()->create('song.mp3', 512, 'audio/mpeg'),
            'events' => [
                [
                    'title' => 'AKAD NIKAH',
                    'event_date_label' => 'Minggu, 20 Desember 2026',
                    'time_label' => '08:00 WIB',
                    'location_label' => 'Masjid Agung',
                ],
            ],
            'co_hosts' => [
                ['name' => 'Keluarga Besar Saputra', 'role_title' => 'Tuan Rumah'],
            ],
            'bank_accounts' => [
                [
                    'bank_name' => 'BCA',
                    'account_number' => '1234567890',
                    'account_holder' => 'Doni Saputra',
                ],
            ],
        ]);

        $invitation = Invitation::query()->where('slug', 'doni-maya')->firstOrFail();

        $response->assertRedirect("{$this->adminHost}/invitations/{$invitation->ulid}/edit");
        $this->assertTrue($invitation->is_primary);
        $this->assertNotNull($invitation->background_image_path);
        $this->assertNotNull($invitation->music_path);
        Storage::disk('public')->assertExists($invitation->background_image_path);
        Storage::disk('public')->assertExists($invitation->music_path);
        $this->assertCount(1, $invitation->events);
        $this->assertCount(1, $invitation->coHosts);
        $this->assertCount(1, $invitation->bankAccounts);
    }

    public function test_setting_primary_invitation_clears_previous_primary(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $first = Invitation::factory()->primary()->create();
        $second = Invitation::factory()->create(['is_primary' => false]);

        $this->actingAs($admin)
            ->patch("{$this->adminHost}/invitations/{$second->ulid}/primary")
            ->assertRedirect();

        $this->assertFalse($first->refresh()->is_primary);
        $this->assertTrue($second->refresh()->is_primary);
    }

    public function test_admin_can_bulk_import_guests_and_export_rsvps_to_xlsx(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $invitation = Invitation::factory()->create(['slug' => 'rizki-aurelia']);

        $this->actingAs($admin)
            ->post("{$this->adminHost}/invitations/{$invitation->ulid}/guests/bulk", [
                'raw_names' => "Andi | 0812-3456-789\nBapak Sari | 0812999888 | VIP",
                'name_prefix' => 'Bapak',
                'name_suffix' => '& Keluarga',
                'group_label' => 'Keluarga',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('invitation_guests', 2);
        $this->assertDatabaseHas('invitation_guests', [
            'invitation_id' => $invitation->id,
            'name' => 'Bapak Andi & Keluarga',
            'phone' => '628123456789',
            'group_label' => 'Keluarga',
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('invitation_guests', [
            'invitation_id' => $invitation->id,
            'name' => 'Bapak Sari & Keluarga',
            'phone' => '62812999888',
            'group_label' => 'VIP',
            'created_by' => $admin->id,
        ]);

        // Another admin adds a guest; filtering by creator ULID returns only matching guests
        $otherAdmin = User::factory()->create(['is_admin' => true, 'name' => 'Aurelia']);
        $this->actingAs($otherAdmin)
            ->post("{$this->adminHost}/invitations/{$invitation->ulid}/guests", [
                'name' => 'Tamu Aurelia',
                'phone' => '085612345678',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get("{$this->adminHost}/invitations/{$invitation->ulid}/guests?created_by={$otherAdmin->ulid}")
            ->assertOk()
            ->assertSee('Tamu Aurelia')
            ->assertDontSee('Bapak Sari');

        // Async toggle sent returns JSON without full-page redirect
        $guestAurelia = $invitation->guests()->where('name', 'Tamu Aurelia')->firstOrFail();
        $this->actingAs($admin)
            ->patchJson("{$this->adminHost}/invitations/{$invitation->ulid}/guests/{$guestAurelia->ulid}/toggle")
            ->assertOk()
            ->assertJsonPath('data.id', $guestAurelia->ulid)
            ->assertJsonPath('data.is_sent', true);

        $this->assertTrue($guestAurelia->refresh()->is_sent);

        // Explicit is_sent=true (used by auto-mark on Share/WA click) stays idempotent
        $this->actingAs($admin)
            ->patchJson("{$this->adminHost}/invitations/{$invitation->ulid}/guests/{$guestAurelia->ulid}/toggle", [
                'is_sent' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_sent', true);

        $this->assertTrue($guestAurelia->refresh()->is_sent);

        $rsvp = InvitationRsvp::query()->create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Bapak Andi',
            'attendance' => AttendanceStatus::Hadir,
            'wish_text' => 'Selamat berbahagia!',
            'is_visible' => true,
        ]);

        $this->actingAs($admin)
            ->patch("{$this->adminHost}/invitations/{$invitation->ulid}/rsvps/{$rsvp->ulid}/toggle")
            ->assertRedirect();
        $this->assertFalse($rsvp->refresh()->is_visible);

        $exportResponse = $this->actingAs($admin)
            ->get("{$this->adminHost}/invitations/{$invitation->ulid}/rsvps/export");

        $exportResponse->assertOk();
        $exportResponse->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $this->actingAs($admin)
            ->get("{$this->adminHost}/invitations/{$invitation->ulid}/rsvps")
            ->assertOk()
            ->assertSee('Bapak Andi');

        $this->actingAs($admin)
            ->get("{$this->adminHost}/invitations/{$invitation->ulid}/guests")
            ->assertOk()
            ->assertSee('Bapak Andi')
            ->assertSee('id="share-sent-modal"', false);
    }

    public function test_guest_list_pagination_renders_indonesian_labels(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $invitation = Invitation::factory()->create(['slug' => 'paginated-couple']);

        $rawNames = collect(range(1, 30))
            ->map(fn (int $i) => "Tamu Ke-{$i}")
            ->implode("\n");

        $this->actingAs($admin)
            ->post("{$this->adminHost}/invitations/{$invitation->ulid}/guests/bulk", [
                'raw_names' => $rawNames,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get("{$this->adminHost}/invitations/{$invitation->ulid}/guests")
            ->assertOk()
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertDontSee('pagination.next')
            ->assertDontSee('pagination.previous');
    }
}

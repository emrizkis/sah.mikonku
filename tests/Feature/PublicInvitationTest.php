<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicInvitationTest extends TestCase
{
    use RefreshDatabase;

    private string $invitationHost = 'http://sah.mikonku.test';

    public function test_primary_invitation_renders_on_invitation_root_domain(): void
    {
        $invitation = Invitation::factory()->primary()->create([
            'slug' => 'rizki-aurelia',
            'title' => 'Undangan Pernikahan Rizki & Aurelia',
            'groom_short_name' => 'Rizki',
            'bride_short_name' => 'Aurelia',
        ]);

        $response = $this->get("{$this->invitationHost}/?to=Bapak%20Budi");

        $response->assertOk();
        $response->assertSee($invitation->title);
        $response->assertSee('Bapak Budi');
    }

    public function test_invitation_renders_by_slug(): void
    {
        $invitation = Invitation::factory()->create([
            'slug' => 'andi-siti',
            'groom_full_name' => 'Andi Pratama',
            'bride_full_name' => 'Siti Aisyah',
        ]);

        $response = $this->get("{$this->invitationHost}/{$invitation->slug}");

        $response->assertOk();
        $response->assertSee('Andi Pratama');
        $response->assertSee('Siti Aisyah');
    }

    public function test_draft_invitation_returns_not_found(): void
    {
        $draft = Invitation::factory()->draft()->create(['slug' => 'draft-wedding']);

        $this->get("{$this->invitationHost}/{$draft->slug}")->assertNotFound();
    }

    public function test_guest_can_submit_rsvp_and_list_only_visible_wishes(): void
    {
        $invitation = Invitation::factory()->create(['slug' => 'rizki-aurelia']);

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Hidden Spam',
            'attendance' => AttendanceStatus::Tidak,
            'wish_text' => 'Should not appear',
            'is_visible' => false,
        ]);

        $postResponse = $this->postJson("{$this->invitationHost}/{$invitation->slug}/rsvps", [
            'name' => '<b>Budi Santoso</b>',
            'attendance' => AttendanceStatus::Hadir->value,
            'wishText' => '<script>alert(1)</script>Semoga samawa!',
        ]);

        $postResponse->assertCreated();
        $postResponse->assertJsonPath('data.name', 'Budi Santoso');
        $postResponse->assertJsonPath('data.wishText', 'alert(1)Semoga samawa!');

        $this->assertDatabaseHas('invitation_rsvps', [
            'invitation_id' => $invitation->id,
            'guest_name' => 'Budi Santoso',
            'attendance' => 'hadir',
        ]);

        $listResponse = $this->getJson("{$this->invitationHost}/{$invitation->slug}/rsvps");
        $listResponse->assertOk();
        $listResponse->assertJsonCount(1, 'data');
        $listResponse->assertJsonPath('data.0.name', 'Budi Santoso');
    }
}

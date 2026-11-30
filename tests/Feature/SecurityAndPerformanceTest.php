<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use App\Services\MediaStorageService;
use App\Services\RsvpXlsxExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private string $adminHost = 'http://mikonku.test';

    private string $invitationHost = 'http://sah.mikonku.test';

    public function test_security_headers_are_applied_to_public_and_admin_responses(): void
    {
        Invitation::factory()->primary()->create(['slug' => 'rizki-aurelia']);

        $publicResponse = $this->get("{$this->invitationHost}/");
        $publicResponse->assertOk();
        $publicResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $publicResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $publicResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("object-src 'none'", (string) $publicResponse->headers->get('Content-Security-Policy'));

        $adminLoginResponse = $this->get("{$this->adminHost}/login");
        $adminLoginResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $adminLoginResponse->headers->get('Cache-Control'));
    }

    public function test_rsvp_honeypot_blocks_bot_submissions(): void
    {
        $invitation = Invitation::factory()->create(['slug' => 'rizki-aurelia']);

        $response = $this->postJson("{$this->invitationHost}/{$invitation->slug}/rsvps", [
            'website' => 'https://spam-bot.example',
            'name' => 'Spam Bot',
            'attendance' => AttendanceStatus::Hadir->value,
            'wishText' => 'Buy cheap pills!',
        ]);

        $response->assertUnprocessable();
        $this->assertDatabaseCount('invitation_rsvps', 0);
    }

    public function test_untrusted_maps_embed_url_and_path_traversal_logo_are_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post("{$this->adminHost}/invitations", [
            'slug' => 'test-security',
            'title' => 'Security Test',
            'status' => InvitationStatus::Published->value,
            'primary_color' => '#5d6d53',
            'accent_color' => '#d4af37',
            'background_color' => '#e9ece6',
            'cover_subtitle' => 'THE WEDDING OF',
            'cover_button_text' => 'Buka Undangan',
            'groom_short_name' => 'A',
            'groom_full_name' => 'A Full',
            'bride_short_name' => 'B',
            'bride_full_name' => 'B Full',
            'maps_embed_url' => 'https://evil.example/phishing',
            'bank_accounts' => [
                [
                    'bank_name' => 'BCA',
                    'account_number' => '12345',
                    'account_holder' => 'Tester',
                    'logo_path' => '../../.env',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['maps_embed_url', 'bank_accounts.0.logo_path']);
    }

    public function test_media_storage_blocks_path_traversal_deletion_and_url_generation(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('secret.txt', 'do-not-delete');

        $media = new MediaStorageService('public');
        $media->deleteIfLocal('../secret.txt');
        $media->deleteIfLocal('secret.txt');

        Storage::disk('public')->assertExists('secret.txt');
        $this->assertNull($media->url('../../.env'));
        $this->assertSame('/media/images/banks/logo.png', $media->url('images/banks/logo.png'));

        Storage::disk('public')->put('audio/sample.mp3', 'fake-mp3-bytes');
        $this->get("{$this->invitationHost}/media/audio/sample.mp3")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get("{$this->invitationHost}/media/secret.txt")->assertNotFound();
        $this->get("{$this->invitationHost}/media/../../.env")->assertNotFound();
    }

    public function test_xlsx_exporter_neutralizes_spreadsheet_formula_injection(): void
    {
        $exporter = app(RsvpXlsxExporter::class);

        $this->assertSame("'=CMD|' /C calc'!A0", $exporter->sanitizeSpreadsheetCell("=CMD|' /C calc'!A0"));
        $this->assertSame("'+1+1", $exporter->sanitizeSpreadsheetCell('+1+1'));
        $this->assertSame("'-2+3", $exporter->sanitizeSpreadsheetCell('-2+3'));
        $this->assertSame("'@SUM(A1:A2)", $exporter->sanitizeSpreadsheetCell('@SUM(A1:A2)'));
        $this->assertSame('Selamat menempuh hidup baru!', $exporter->sanitizeSpreadsheetCell('Selamat menempuh hidup baru!'));
    }

    public function test_public_invitation_and_rsvp_cache_is_populated_and_invalidated_on_write(): void
    {
        Cache::flush();
        $invitation = Invitation::factory()->primary()->create([
            'slug' => 'cache-couple',
            'title' => 'Original Title',
        ]);

        $this->get("{$this->invitationHost}/cache-couple")
            ->assertOk()
            ->assertSee('Original Title');

        $this->assertTrue(Cache::has('wedding:invitation:slug:cache-couple'));

        app(InvitationService::class)->update($invitation, [
            'slug' => 'cache-couple',
            'title' => 'Updated Title',
            'status' => InvitationStatus::Published->value,
            'is_primary' => true,
            'groom_short_name' => $invitation->groom_short_name,
            'bride_short_name' => $invitation->bride_short_name,
        ]);

        $this->assertFalse(Cache::has('wedding:invitation:slug:cache-couple'));

        $this->get("{$this->invitationHost}/cache-couple")
            ->assertOk()
            ->assertSee('Updated Title');

        // Also ensure random 404 slugs are NOT cached (anti cache-flooding)
        $this->get("{$this->invitationHost}/random-nonexistent-slug")->assertNotFound();
        $this->assertFalse(Cache::has('wedding:invitation:slug:random-nonexistent-slug'));
    }

    public function test_admin_dashboard_loads_cleanly_under_strict_eloquent_mode(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $invitation = Invitation::factory()->primary()->create();

        $this->actingAs($admin)
            ->get("{$this->adminHost}/")
            ->assertOk()
            ->assertSee('Dashboard');

        // Numeric IDs must return 404 (anti-enumeration), while ULIDs resolve cleanly
        $this->actingAs($admin)
            ->get("{$this->adminHost}/invitations/{$invitation->id}/edit")
            ->assertNotFound();

        $this->actingAs($admin)
            ->get("{$this->adminHost}/invitations/{$invitation->ulid}/edit")
            ->assertOk();
    }
}

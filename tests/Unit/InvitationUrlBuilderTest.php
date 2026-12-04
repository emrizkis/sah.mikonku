<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Services\InvitationUrlBuilder;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InvitationUrlBuilderTest extends TestCase
{
    public function test_builds_public_and_rich_whatsapp_messages_correctly(): void
    {
        config([
            'wedding.scheme' => 'https',
            'wedding.port' => '',
            'wedding.domains.invitation' => 'sah.mikonku.com',
            'wedding.domains.admin' => 'mikonku.com',
        ]);

        $builder = new InvitationUrlBuilder;
        $invitation = new Invitation([
            'slug' => 'rizki-aurelia',
            'is_primary' => true,
            'groom_short_name' => 'Rizki',
            'bride_short_name' => 'Aurelia',
            'opening_greeting' => "Assalamu'alaikum\nWarahmatullahi Wabarakatuh.",
            'closing_greeting' => "Wassalamu'alaikum Warahmatullahi Wabarakatuh",
            'venue_name' => 'PONDOK YAPANZA',
            'venue_address' => 'Jl. Abdul Fatah, Tenjolaya, Bogor',
        ]);
        $invitation->updated_at = Carbon::createFromTimestamp(1700000000);
        $expectedVersion = $invitation->updated_at->getTimestamp();
        $invitation->setRelation('events', collect([
            new InvitationEvent([
                'title' => 'AKAD NIKAH',
                'event_date_label' => 'Rabu, 09 Desember 2026',
                'time_label' => '10:00 WIB - Selesai',
                'location_label' => 'KUA Tenjolaya',
            ]),
            new InvitationEvent([
                'title' => 'RESEPSI',
                'event_date_label' => 'Sabtu, 12 Desember 2026',
                'time_label' => '09:00 - 14:00 WIB',
                'location_label' => null,
            ]),
        ]));

        $this->assertSame(
            'https://sah.mikonku.com/rizki-aurelia?to=Bapak%20Budi',
            $builder->publicUrl($invitation, 'Bapak Budi')
        );

        $this->assertSame(
            "https://sah.mikonku.com/?v={$expectedVersion}&to=Keluarga%20Besar%20Alm.%20Wa%20Warsa",
            $builder->publicUrl($invitation, 'Keluarga Besar Alm. Wa Warsa', useRootIfPrimary: true, includeCacheBuster: true)
        );

        $message = $builder->whatsappMessage($invitation, 'Keluarga Besar Alm. Wa Warsa');
        $this->assertStringContainsString('*Keluarga Besar Alm. Wa Warsa*', $message);
        $this->assertStringContainsString("Assalamu'alaikum Warahmatullahi Wabarakatuh.", $message);
        $this->assertStringContainsString('*Akad Nikah*', $message);
        $this->assertStringContainsString('📅 Rabu, 09 Desember 2026', $message);
        $this->assertStringContainsString('📍 KUA Tenjolaya', $message);
        $this->assertStringContainsString('*Resepsi*', $message);
        $this->assertStringContainsString('📍 PONDOK YAPANZA (Jl. Abdul Fatah, Tenjolaya, Bogor)', $message);
        $this->assertStringContainsString("https://sah.mikonku.com/?v={$expectedVersion}&to=Keluarga%20Besar%20Alm.%20Wa%20Warsa", $message);
        $this->assertStringContainsString("Wassalamu'alaikum Warahmatullahi Wabarakatuh", $message);
        $this->assertStringContainsString("Salam hangat,\nRizki & Aurelia", $message);

        $waUrl = $builder->whatsappShareUrl($invitation, 'Bapak Budi', '+62 812-3456-7890');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $waUrl);
    }

    public function test_supports_custom_whatsapp_template_placeholders(): void
    {
        config([
            'wedding.scheme' => 'https',
            'wedding.port' => '',
            'wedding.domains.invitation' => 'sah.mikonku.com',
        ]);

        $builder = new InvitationUrlBuilder;
        $invitation = new Invitation([
            'slug' => 'rizki-aurelia',
            'is_primary' => false,
            'groom_short_name' => 'Rizki',
            'bride_short_name' => 'Aurelia',
            'whatsapp_template' => 'Halo *{guest_name}*, buka undangan {couple_name} di {link}',
        ]);
        $invitation->setRelation('events', collect());

        $message = $builder->whatsappMessage($invitation, 'Ibu Sari');
        $this->assertSame(
            'Halo *Ibu Sari*, buka undangan Rizki & Aurelia di https://sah.mikonku.com/rizki-aurelia?to=Ibu%20Sari',
            $message
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Invitation;
use App\Services\InvitationUrlBuilder;
use Tests\TestCase;

class InvitationUrlBuilderTest extends TestCase
{
    public function test_builds_public_and_whatsapp_urls_correctly(): void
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
        ]);

        $this->assertSame(
            'https://sah.mikonku.com/rizki-aurelia?to=Bapak%20Budi',
            $builder->publicUrl($invitation, 'Bapak Budi')
        );

        $this->assertSame(
            'https://sah.mikonku.com/?to=Bapak%20Budi',
            $builder->publicUrl($invitation, 'Bapak Budi', useRootIfPrimary: true)
        );

        $waUrl = $builder->whatsappShareUrl($invitation, 'Bapak Budi', '+62 812-3456-7890');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $waUrl);
        $this->assertStringContainsString(rawurlencode('https://sah.mikonku.com/rizki-aurelia?to=Bapak%20Budi'), $waUrl);
    }
}

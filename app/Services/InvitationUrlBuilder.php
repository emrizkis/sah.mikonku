<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invitation;

class InvitationUrlBuilder
{
    public function publicUrl(Invitation $invitation, ?string $guestName = null, bool $useRootIfPrimary = false): string
    {
        $base = $this->baseUrl((string) config('wedding.domains.invitation'));
        $path = ($useRootIfPrimary && $invitation->is_primary) ? '/' : '/'.rawurlencode($invitation->slug);

        $url = rtrim($base, '/').$path;

        if ($guestName !== null && trim($guestName) !== '') {
            $url .= '?to='.rawurlencode(trim($guestName));
        }

        return $url;
    }

    public function whatsappShareUrl(Invitation $invitation, string $guestName, ?string $phone = null): string
    {
        $link = $this->publicUrl($invitation, $guestName);
        $couple = $invitation->couple_display_name;

        $message = implode("\n", [
            "Assalamu'alaikum Wr. Wb.",
            '',
            "Yth. {$guestName}",
            '',
            "Tanpa mengurangi rasa hormat, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara pernikahan kami ({$couple}).",
            '',
            'Berikut link undangan lengkap:',
            $link,
            '',
            'Merupakan suatu kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu. Terima kasih.',
        ]);

        $cleanPhone = $phone !== null ? preg_replace('/[^0-9]/', '', $phone) : '';
        $prefix = $cleanPhone !== '' ? "https://wa.me/{$cleanPhone}" : 'https://wa.me/';

        return $prefix.'?text='.rawurlencode($message);
    }

    public function adminBaseUrl(): string
    {
        return $this->baseUrl((string) config('wedding.domains.admin'));
    }

    private function baseUrl(string $domain): string
    {
        $scheme = (string) config('wedding.scheme', 'http');
        $port = (string) config('wedding.port', '');
        $portSuffix = ($port !== '' && ! in_array($port, ['80', '443'], true)) ? ":{$port}" : '';

        return "{$scheme}://{$domain}{$portSuffix}";
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationEvent;
use Illuminate\Support\Str;

class InvitationUrlBuilder
{
    public function publicUrl(
        Invitation $invitation,
        ?string $guestName = null,
        bool $useRootIfPrimary = false,
        bool $includeCacheBuster = false,
    ): string {
        $base = $this->baseUrl((string) config('wedding.domains.invitation'));
        $path = ($useRootIfPrimary && $invitation->is_primary) ? '/' : '/'.rawurlencode($invitation->slug);

        $url = rtrim($base, '/').$path;
        $params = [];

        if ($includeCacheBuster && $invitation->updated_at !== null) {
            $params[] = 'v='.$invitation->updated_at->getTimestamp();
        }

        if ($guestName !== null && trim($guestName) !== '') {
            $params[] = 'to='.rawurlencode(trim($guestName));
        }

        if ($params !== []) {
            $url .= '?'.implode('&', $params);
        }

        return $url;
    }

    public function whatsappMessage(Invitation $invitation, string $guestName, bool $useRootIfPrimary = true): string
    {
        $cleanGuest = trim($guestName) !== '' ? trim($guestName) : 'Tamu Undangan';
        $link = $this->publicUrl(
            invitation: $invitation,
            guestName: $cleanGuest,
            useRootIfPrimary: $useRootIfPrimary,
            includeCacheBuster: true,
        );

        $eventsBlock = $this->formatEventsBlock($invitation);
        $couple = $invitation->couple_display_name;
        $venueSummary = $this->formatVenueSummary($invitation);
        $openingGreeting = $this->normalizeInlineGreeting($invitation->opening_greeting);
        $closingGreeting = $this->normalizeInlineGreeting($invitation->closing_greeting);

        $customTemplate = trim((string) ($invitation->whatsapp_template ?? ''));
        if ($customTemplate !== '') {
            return strtr($customTemplate, [
                '{guest_name}' => $cleanGuest,
                '{couple_name}' => $couple,
                '{opening_greeting}' => $openingGreeting,
                '{closing_greeting}' => $closingGreeting,
                '{events}' => $eventsBlock,
                '{link}' => $link,
                '{venue_name}' => (string) ($invitation->venue_name ?? ''),
                '{venue_address}' => (string) ($invitation->venue_address ?? ''),
                '{venue}' => $venueSummary,
            ]);
        }

        $eventNames = $invitation->relationLoaded('events') && $invitation->events->isNotEmpty()
            ? $invitation->events->map(fn (InvitationEvent $e): string => $this->humanizeEventTitle($e->title))->join(' dan ')
            : 'pernikahan';

        $lines = [
            'Kepada Yth.',
            'Bapak/Ibu/Saudara/i',
            "*{$cleanGuest}*",
        ];

        if ($openingGreeting !== '') {
            $lines[] = '';
            $lines[] = $openingGreeting;
        }

        $lines[] = '';
        $lines[] = "Perkenankan kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara {$eventNames} pernikahan kami pada:";

        if ($eventsBlock !== '') {
            $lines[] = '';
            $lines[] = $eventsBlock;
        }

        $lines[] = '';
        $lines[] = 'Berikut kami cantumkan link undangan untuk informasi lengkap acara kami:';
        $lines[] = '';
        $lines[] = $link;
        $lines[] = '';
        $lines[] = 'Kami sangat menghargai kesediaan Bapak/Ibu/Saudara/i untuk membantu kami mempersiapkan acara ini dengan lebih baik dengan mengisi formulir kehadiran yang terdapat pada undangan.';
        $lines[] = '';
        $lines[] = 'Merupakan suatu kebahagiaan untuk kami apabila Bapak/Ibu/Saudara/i dapat hadir dan memberikan doa restu. Terima kasih atas perhatiannya.';

        if ($closingGreeting !== '') {
            $lines[] = '';
            $lines[] = $closingGreeting;
        }

        $lines[] = '';
        $lines[] = 'Salam hangat,';
        $lines[] = $couple;

        return implode("\n", $lines);
    }

    public function whatsappShareUrl(Invitation $invitation, string $guestName, ?string $phone = null, bool $useRootIfPrimary = true): string
    {
        $message = $this->whatsappMessage($invitation, $guestName, $useRootIfPrimary);

        $cleanPhone = $phone !== null ? preg_replace('/[^0-9]/', '', $phone) : '';
        $prefix = $cleanPhone !== '' ? "https://wa.me/{$cleanPhone}" : 'https://wa.me/';

        return $prefix.'?text='.rawurlencode($message);
    }

    public function adminBaseUrl(): string
    {
        return $this->baseUrl((string) config('wedding.domains.admin'));
    }

    private function formatEventsBlock(Invitation $invitation): string
    {
        if (! $invitation->relationLoaded('events') || $invitation->events->isEmpty()) {
            return '';
        }

        $venueSummary = $this->formatVenueSummary($invitation);
        $blocks = [];

        foreach ($invitation->events as $event) {
            $eventLines = [
                '*'.$this->humanizeEventTitle($event->title).'*',
            ];

            if (trim((string) $event->event_date_label) !== '') {
                $eventLines[] = '📅 '.trim((string) $event->event_date_label);
            }

            if (trim((string) $event->time_label) !== '') {
                $eventLines[] = '⏰ '.trim((string) $event->time_label);
            }

            $location = trim((string) ($event->location_label ?? '')) !== ''
                ? trim((string) $event->location_label)
                : $venueSummary;

            if ($location !== '') {
                $eventLines[] = '📍 '.$location;
            }

            $blocks[] = implode("\n", $eventLines);
        }

        return implode("\n\n", $blocks);
    }

    private function formatVenueSummary(Invitation $invitation): string
    {
        $name = trim((string) ($invitation->venue_name ?? ''));
        $address = trim((string) ($invitation->venue_address ?? ''));

        if ($name !== '' && $address !== '') {
            return "{$name} ({$address})";
        }

        return $name !== '' ? $name : $address;
    }

    private function normalizeInlineGreeting(?string $greeting): string
    {
        if ($greeting === null) {
            return '';
        }

        return trim((string) preg_replace('/\s+/u', ' ', $greeting));
    }

    private function humanizeEventTitle(string $title): string
    {
        $trimmed = trim($title);

        // Convert ALL CAPS titles like "AKAD NIKAH" into "Akad Nikah" for neat WhatsApp typography
        if ($trimmed !== '' && $trimmed === mb_strtoupper($trimmed)) {
            return Str::title(mb_strtolower($trimmed));
        }

        return $trimmed;
    }

    private function baseUrl(string $domain): string
    {
        $scheme = (string) config('wedding.scheme', 'http');
        $port = (string) config('wedding.port', '');
        $portSuffix = ($port !== '' && ! in_array($port, ['80', '443'], true)) ? ":{$port}" : '';

        return "{$scheme}://{$domain}{$portSuffix}";
    }
}

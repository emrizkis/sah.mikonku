<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\AttendanceStatus;

final readonly class RsvpSubmissionData
{
    public function __construct(
        public string $guestName,
        public AttendanceStatus $attendance,
        public string $wishText,
        public ?string $ipAddress = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'guest_name' => trim($this->guestName),
            'attendance' => $this->attendance,
            'wish_text' => trim($this->wishText),
            'is_visible' => true,
            'ip_address' => $this->ipAddress,
        ];
    }
}

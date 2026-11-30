<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class GuestData
{
    public function __construct(
        public string $name,
        public ?string $phone = null,
        public ?string $groupLabel = null,
        public bool $isSent = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => trim($this->name),
            'phone' => $this->phone !== null && trim($this->phone) !== '' ? preg_replace('/[^0-9]/', '', $this->phone) : null,
            'group_label' => $this->groupLabel !== null && trim($this->groupLabel) !== '' ? trim($this->groupLabel) : null,
            'is_sent' => $this->isSent,
        ];
    }
}

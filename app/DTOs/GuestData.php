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
        public ?int $createdBy = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => trim($this->name),
            'phone' => self::normalizeIndonesianPhone($this->phone),
            'group_label' => $this->groupLabel !== null && trim($this->groupLabel) !== '' ? trim($this->groupLabel) : null,
            'is_sent' => $this->isSent,
            'created_by' => $this->createdBy,
        ];
    }

    public static function normalizeIndonesianPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}

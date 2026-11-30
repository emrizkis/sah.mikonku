<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class RsvpSummaryData
{
    public function __construct(
        public int $total,
        public int $hadir,
        public int $tidak,
        public int $ragu,
    ) {}
}

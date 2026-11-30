<?php

declare(strict_types=1);

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Tidak = 'tidak';
    case Ragu = 'ragu';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Tidak => 'Tidak Hadir',
            self::Ragu => 'Masih Ragu',
        };
    }

    public function optionLabel(): string
    {
        return match ($this) {
            self::Hadir => 'Ya, Saya Akan Hadir',
            self::Tidak => 'Maaf, Saya Tidak Bisa Hadir',
            self::Ragu => 'Masih Ragu / Mungkin Hadir',
        };
    }

    public function cssBadgeClass(): string
    {
        return match ($this) {
            self::Hadir => 'badge-hadir',
            self::Tidak => 'badge-tidak',
            self::Ragu => 'badge-ragu',
        };
    }
}

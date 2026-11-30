<?php

declare(strict_types=1);

namespace App\Enums;

enum InvitationStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Archived => 'Archived',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Published => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Archived => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

enum Permission: string
{
    case ViewInvitations = 'invitations.view';
    case CreateInvitations = 'invitations.create';
    case EditInvitations = 'invitations.edit';
    case SetPrimaryInvitation = 'invitations.set_primary';
    case DeleteInvitations = 'invitations.delete';

    case ViewGuests = 'guests.view';
    case ManageGuests = 'guests.manage';

    case ViewRsvps = 'rsvps.view';
    case ModerateRsvps = 'rsvps.moderate';
    case ExportRsvps = 'rsvps.export';

    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewInvitations => 'Lihat Daftar Undangan',
            self::CreateInvitations => 'Buat Undangan Baru',
            self::EditInvitations => 'Edit Konfigurasi & Upload Media Undangan',
            self::SetPrimaryInvitation => 'Atur Undangan Utama (Root /)',
            self::DeleteInvitations => 'Hapus Undangan',
            self::ViewGuests => 'Lihat Daftar Tamu & Salin Link/WA',
            self::ManageGuests => 'Tambah, Impor, Tandai & Hapus Tamu',
            self::ViewRsvps => 'Lihat Data RSVP & Ucapan',
            self::ModerateRsvps => 'Moderasi (Sembunyikan/Hapus) RSVP',
            self::ExportRsvps => 'Export Rekap RSVP ke Excel (.xlsx)',
            self::ManageUsers => 'Kelola Akun Admin / Panitia',
            self::ManageRoles => 'Generate & Kelola Role',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::ViewInvitations,
            self::CreateInvitations,
            self::EditInvitations,
            self::SetPrimaryInvitation,
            self::DeleteInvitations => 'Undangan',

            self::ViewGuests,
            self::ManageGuests => 'Daftar Tamu',

            self::ViewRsvps,
            self::ModerateRsvps,
            self::ExportRsvps => 'RSVP & Ucapan',

            self::ManageUsers,
            self::ManageRoles => 'Akses & Manajemen Akun',
        };
    }

    /**
     * @return array<string, list<self>>
     */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::cases() as $permission) {
            $groups[$permission->group()][] = $permission;
        }

        return $groups;
    }

    /**
     * @return list<string>
     */
    public static function allValues(): array
    {
        return array_map(static fn (self $p): string => $p->value, self::cases());
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $presets = [
            [
                'slug' => Role::SUPER_ADMIN_SLUG,
                'name' => 'Super Admin',
                'description' => 'Akses penuh ke seluruh undangan, tamu, RSVP, manajemen akun, dan role.',
                'is_system' => true,
                'permissions' => Permission::allValues(),
            ],
            [
                'slug' => 'editor-undangan',
                'name' => 'Editor Undangan',
                'description' => 'Dapat membuat/mengedit undangan, upload media, kelola tamu, dan moderasi RSVP.',
                'is_system' => false,
                'permissions' => [
                    Permission::ViewInvitations->value,
                    Permission::CreateInvitations->value,
                    Permission::EditInvitations->value,
                    Permission::ViewGuests->value,
                    Permission::ManageGuests->value,
                    Permission::ViewRsvps->value,
                    Permission::ModerateRsvps->value,
                    Permission::ExportRsvps->value,
                ],
            ],
            [
                'slug' => 'panitia-tamu',
                'name' => 'Panitia Tamu',
                'description' => 'Khusus menambah/impor daftar tamu undangan, menyalin link personal, dan kirim WhatsApp.',
                'is_system' => false,
                'permissions' => [
                    Permission::ViewInvitations->value,
                    Permission::ViewGuests->value,
                    Permission::ManageGuests->value,
                ],
            ],
            [
                'slug' => 'moderator-rsvp',
                'name' => 'Moderator RSVP',
                'description' => 'Memantau kehadiran tamu, menyembunyikan ucapan spam, dan export Excel RSVP.',
                'is_system' => false,
                'permissions' => [
                    Permission::ViewInvitations->value,
                    Permission::ViewRsvps->value,
                    Permission::ModerateRsvps->value,
                    Permission::ExportRsvps->value,
                ],
            ],
        ];

        foreach ($presets as $preset) {
            Role::query()->updateOrCreate(
                ['slug' => $preset['slug']],
                [
                    'name' => $preset['name'],
                    'description' => $preset['description'],
                    'is_system' => $preset['is_system'],
                    'permissions' => $preset['permissions'],
                ],
            );
        }
    }
}

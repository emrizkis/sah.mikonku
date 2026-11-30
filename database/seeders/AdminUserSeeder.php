<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->first();

        User::query()->updateOrCreate(
            ['email' => 'admin@mikonku.com'],
            [
                'name' => 'Super Admin Mikonku',
                'password' => Hash::make('password123'),
                'is_admin' => true,
                'role_id' => $superAdminRole?->id,
                'restrict_to_assigned_invitations' => false,
                'email_verified_at' => now(),
            ]
        );
    }
}

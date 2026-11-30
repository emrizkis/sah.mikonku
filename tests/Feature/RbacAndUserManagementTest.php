<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $adminHost = 'http://mikonku.test';

    private function createSuperAdmin(): User
    {
        $this->seed(RoleSeeder::class);
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();

        return User::factory()->create([
            'is_admin' => true,
            'role_id' => $superRole->id,
        ]);
    }

    public function test_super_admin_can_generate_custom_role_and_create_scoped_guest_account(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $invA = Invitation::factory()->create(['slug' => 'couple-a', 'title' => 'Pernikahan A']);
        $invB = Invitation::factory()->create(['slug' => 'couple-b', 'title' => 'Pernikahan B']);

        // 1. Generate custom role with only guests.manage permission
        $this->actingAs($superAdmin)
            ->post("{$this->adminHost}/roles", [
                'name' => 'Panitia Tamu Khusus',
                'description' => 'Hanya tambah tamu undangan',
                'permissions' => [Permission::ManageGuests->value],
            ])
            ->assertRedirect("{$this->adminHost}/roles");

        $customRole = Role::query()->where('slug', 'panitia-tamu-khusus')->firstOrFail();
        $this->assertTrue($customRole->hasPermission(Permission::ManageGuests));
        $this->assertTrue($customRole->hasPermission(Permission::ViewGuests));
        $this->assertTrue($customRole->hasPermission(Permission::ViewInvitations));
        $this->assertFalse($customRole->hasPermission(Permission::EditInvitations));

        // 2. Create account with that custom role restricted ONLY to Invitation A
        $this->actingAs($superAdmin)
            ->post("{$this->adminHost}/users", [
                'name' => 'Panitia A',
                'email' => 'panitia-a@mikonku.com',
                'password' => 'SecretPass123',
                'password_confirmation' => 'SecretPass123',
                'role_id' => $customRole->id,
                'restrict_to_assigned_invitations' => true,
                'invitation_ids' => [$invA->id],
            ])
            ->assertRedirect("{$this->adminHost}/users");

        $panitia = User::query()->where('email', 'panitia-a@mikonku.com')->firstOrFail();

        // 3. Panitia CAN view Invitation A in list and add guests to Invitation A
        $this->actingAs($panitia)
            ->get("{$this->adminHost}/invitations")
            ->assertOk()
            ->assertSee('Pernikahan A')
            ->assertDontSee('Pernikahan B');

        $this->actingAs($panitia)
            ->post("{$this->adminHost}/invitations/{$invA->ulid}/guests", [
                'name' => 'Tamu Undangan VIP',
                'phone' => '628123456789',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invitation_guests', [
            'invitation_id' => $invA->id,
            'name' => 'Tamu Undangan VIP',
        ]);

        // 4. Panitia CANNOT access Invitation B (IDOR blocked), CANNOT edit Invitation A, CANNOT manage roles/users
        $this->actingAs($panitia)
            ->get("{$this->adminHost}/invitations/{$invB->ulid}/guests")
            ->assertForbidden();

        $this->actingAs($panitia)
            ->get("{$this->adminHost}/invitations/{$invA->ulid}/edit")
            ->assertForbidden();

        $this->actingAs($panitia)
            ->get("{$this->adminHost}/roles")
            ->assertForbidden();

        $this->actingAs($panitia)
            ->get("{$this->adminHost}/users")
            ->assertForbidden();
    }

    public function test_non_super_admin_with_user_manage_cannot_assign_super_admin_role(): void
    {
        $this->seed(RoleSeeder::class);
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();

        $hrRole = Role::query()->create([
            'name' => 'User Admin',
            'slug' => 'user-admin',
            'is_system' => false,
            'permissions' => [Permission::ManageUsers->value],
        ]);

        $hrUser = User::factory()->create([
            'is_admin' => true,
            'role_id' => $hrRole->id,
        ]);

        $this->actingAs($hrUser)
            ->post("{$this->adminHost}/users", [
                'name' => 'Escalated Account',
                'email' => 'hacker@mikonku.com',
                'password' => 'SecretPass123',
                'password_confirmation' => 'SecretPass123',
                'role_id' => $superRole->id,
            ])
            ->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'hacker@mikonku.com']);
    }

    public function test_system_super_admin_role_and_self_account_cannot_be_deleted(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();

        $this->actingAs($superAdmin)
            ->delete("{$this->adminHost}/roles/{$superRole->ulid}")
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $superRole->id]);

        $this->actingAs($superAdmin)
            ->delete("{$this->adminHost}/users/{$superAdmin->ulid}")
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }
}

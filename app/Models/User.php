<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Permission;
use App\Models\Concerns\HasPublicUlid;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password', 'is_admin', 'role_id', 'restrict_to_assigned_invitations'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicUlid, Notifiable;

    /**
     * Default attribute values so strict missing-attribute checks never fail on freshly created models.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
        'role_id' => null,
        'restrict_to_assigned_invitations' => false,
    ];

    /**
     * Eager load role so permission checks never trigger lazy loading under strict mode.
     *
     * @var list<string>
     */
    protected $with = ['role'];

    /**
     * @var list<int>|null
     */
    private ?array $cachedAssignedInvitationIds = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'restrict_to_assigned_invitations' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return BelongsToMany<Invitation, $this>
     */
    public function assignedInvitations(): BelongsToMany
    {
        return $this->belongsToMany(Invitation::class, 'invitation_user');
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin || $this->role_id !== null;
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role !== null) {
            return $this->role->isSuperAdmin();
        }

        // Legacy fallback when is_admin=true without an explicit role assignment
        return (bool) $this->is_admin && $this->role_id === null;
    }

    public function hasPermission(Permission|string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) $this->role?->hasPermission($permission);
    }

    public function canAccessInvitation(Invitation $invitation): bool
    {
        if ($this->isSuperAdmin() || ! $this->restrict_to_assigned_invitations) {
            return true;
        }

        return in_array($invitation->id, $this->assignedInvitationIds(), true);
    }

    /**
     * @return list<int>
     */
    public function assignedInvitationIds(): array
    {
        if ($this->cachedAssignedInvitationIds === null) {
            /** @var list<int> $ids */
            $ids = DB::table('invitation_user')
                ->where('user_id', $this->id)
                ->pluck('invitation_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $this->cachedAssignedInvitationIds = $ids;
        }

        return $this->cachedAssignedInvitationIds;
    }

    public function clearAssignedInvitationCache(): void
    {
        $this->cachedAssignedInvitationIds = null;
    }

    public function roleDisplayName(): string
    {
        if ($this->role !== null) {
            return $this->role->name;
        }

        return $this->is_admin ? 'Super Admin' : 'User';
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission(Permission::ManageUsers);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'restrict_to_assigned_invitations' => $this->boolean('restrict_to_assigned_invitations'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('user');
        $ignoreId = $target instanceof User ? $target->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($ignoreId)],
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)],
            'role_id' => ['required', 'integer', Rule::exists(Role::class, 'id')],
            'restrict_to_assigned_invitations' => ['boolean'],
            'invitation_ids' => ['nullable', 'array'],
            'invitation_ids.*' => ['integer', Rule::exists(Invitation::class, 'id')],
        ];
    }

    /**
     * @return list<int>
     */
    public function invitationIds(): array
    {
        return array_values(array_map('intval', (array) $this->validated('invitation_ids', [])));
    }
}

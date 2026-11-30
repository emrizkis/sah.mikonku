<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\DTOs\GuestData;
use Illuminate\Foundation\Http\FormRequest;

class StoreGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'group_label' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function toDto(): GuestData
    {
        return new GuestData(
            name: (string) $this->validated('name'),
            phone: $this->validated('phone'),
            groupLabel: $this->validated('group_label'),
        );
    }
}

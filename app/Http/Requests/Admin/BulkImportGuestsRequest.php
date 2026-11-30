<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BulkImportGuestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null
            && $invitation !== null
            && $this->user()->can('manageGuests', $invitation);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'raw_names' => ['required', 'string', 'max:20000'],
            'name_prefix' => ['nullable', 'string', 'max:50'],
            'name_suffix' => ['nullable', 'string', 'max:50'],
            'group_label' => ['nullable', 'string', 'max:100'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\DTOs\RsvpSubmissionData;
use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Invisible honeypot field to trap automated spam bots
            'website' => ['nullable', 'max:0'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'attendance' => ['required', Rule::enum(AttendanceStatus::class)],
            'wishText' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'website.max' => 'Permintaan tidak valid.',
            'name.required' => 'Nama tamu wajib diisi.',
            'attendance.required' => 'Konfirmasi kehadiran wajib dipilih.',
            'wishText.required' => 'Ucapan & doa wajib diisi.',
        ];
    }

    public function toDto(): RsvpSubmissionData
    {
        $cleanName = preg_replace('/[\r\n]+/', ' ', strip_tags((string) $this->validated('name'))) ?? '';
        $cleanWish = strip_tags((string) $this->validated('wishText'));

        return new RsvpSubmissionData(
            guestName: $cleanName,
            attendance: AttendanceStatus::from((string) $this->validated('attendance')),
            wishText: $cleanWish,
            ipAddress: $this->ip(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\InvitationStatus;
use App\Enums\Permission;
use App\Models\Invitation;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class SaveInvitationRequest extends FormRequest
{
    /**
     * Allowed hosts for Google Maps iframe embeds to prevent malicious iframe injection.
     *
     * @var list<string>
     */
    private const ALLOWED_MAPS_EMBED_HOSTS = [
        'maps.google.com',
        'www.google.com',
        'google.com',
    ];

    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $invitation = $this->route('invitation');

        return $invitation instanceof Invitation
            ? $user->can('update', $invitation)
            : $user->can('create', Invitation::class);
    }

    protected function prepareForValidation(): void
    {
        $slugInput = $this->input('slug');
        if (is_string($slugInput) && trim($slugInput) !== '') {
            $this->merge(['slug' => Str::slug($slugInput)]);
        }

        $this->merge([
            'is_primary' => $this->boolean('is_primary'),
            'music_autoplay' => $this->boolean('music_autoplay'),
            'gift_enabled' => $this->boolean('gift_enabled'),
            'rsvp_enabled' => $this->boolean('rsvp_enabled'),
        ]);
    }

    abstract protected function ignoredInvitationId(): ?int;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxImage = (int) config('wedding.uploads.max_image_kb', 5120);
        $maxAudio = (int) config('wedding.uploads.max_audio_kb', 15360);

        return [
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique(Invitation::class, 'slug')->ignore($this->ignoredInvitationId()),
            ],
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(InvitationStatus::class)],
            'is_primary' => ['boolean'],

            // SEO / OG
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxImage}"],
            'og_image_path_url' => ['nullable', 'url:http,https', 'max:500'],
            'remove_og_image' => ['nullable', 'boolean'],

            // Theme & Media (raster images only; SVG uploads disabled to prevent Stored XSS)
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxImage}"],
            'background_image_path_url' => ['nullable', 'url:http,https', 'max:500'],
            'remove_background_image' => ['nullable', 'boolean'],
            'music_file' => ['nullable', 'file', 'mimes:mp3,mpeg,ogg,wav,m4a', "max:{$maxAudio}"],
            'remove_music_file' => ['nullable', 'boolean'],
            'music_autoplay' => ['boolean'],

            // Cover
            'cover_subtitle' => ['required', 'string', 'max:120'],
            'cover_button_text' => ['required', 'string', 'max:120'],

            // Quote
            'quote_arabic' => ['nullable', 'string', 'max:2000'],
            'quote_translation' => ['nullable', 'string', 'max:2000'],
            'quote_source' => ['nullable', 'string', 'max:120'],

            // Profile
            'bismillah_arabic' => ['nullable', 'string', 'max:255'],
            'opening_greeting' => ['nullable', 'string', 'max:255'],
            'opening_text' => ['nullable', 'string', 'max:1000'],
            'groom_short_name' => ['required', 'string', 'max:100'],
            'groom_full_name' => ['required', 'string', 'max:255'],
            'groom_parent_info' => ['nullable', 'string', 'max:500'],
            'groom_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxImage}"],
            'remove_groom_photo' => ['nullable', 'boolean'],
            'bride_short_name' => ['required', 'string', 'max:100'],
            'bride_full_name' => ['required', 'string', 'max:255'],
            'bride_parent_info' => ['nullable', 'string', 'max:500'],
            'bride_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxImage}"],
            'remove_bride_photo' => ['nullable', 'boolean'],

            // Venue & Countdown
            'countdown_target_at' => ['nullable', 'date'],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'venue_address' => ['nullable', 'string', 'max:1000'],
            'maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'maps_embed_url' => [
                'nullable',
                'url:https',
                'max:1500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }
                    $host = strtolower((string) parse_url($value, PHP_URL_HOST));
                    if (! in_array($host, self::ALLOWED_MAPS_EMBED_HOSTS, true)) {
                        $fail('URL Embed Maps hanya diperbolehkan berasal dari domain Google Maps (maps.google.com / www.google.com).');
                    }
                },
            ],

            // Gift & RSVP & Closing
            'gift_enabled' => ['boolean'],
            'gift_title' => ['nullable', 'string', 'max:120'],
            'gift_description' => ['nullable', 'string', 'max:1000'],
            'rsvp_enabled' => ['boolean'],
            'rsvp_description' => ['nullable', 'string', 'max:1000'],
            'closing_title' => ['nullable', 'string', 'max:120'],
            'closing_text' => ['nullable', 'string', 'max:1000'],
            'closing_greeting' => ['nullable', 'string', 'max:255'],
            'closing_signature_label' => ['nullable', 'string', 'max:120'],
            'whatsapp_template' => ['nullable', 'string', 'max:3000'],

            // Repeater sections (bounded max count to prevent DoS via giant payload)
            'events' => ['nullable', 'array', 'max:20'],
            'events.*.title' => ['nullable', 'string', 'max:120'],
            'events.*.event_date_label' => ['nullable', 'string', 'max:120'],
            'events.*.time_label' => ['nullable', 'string', 'max:120'],
            'events.*.location_label' => ['nullable', 'string', 'max:255'],

            'co_hosts' => ['nullable', 'array', 'max:100'],
            'co_hosts.*.name' => ['nullable', 'string', 'max:255'],
            'co_hosts.*.role_title' => ['nullable', 'string', 'max:500'],

            'bank_accounts' => ['nullable', 'array', 'max:20'],
            'bank_accounts.*.bank_name' => ['nullable', 'string', 'max:100'],
            'bank_accounts.*.account_number' => ['nullable', 'string', 'max:100'],
            'bank_accounts.*.account_holder' => ['nullable', 'string', 'max:255'],
            'bank_accounts.*.logo_path' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }
                    $trimmed = trim($value);
                    $isHttpsUrl = filter_var($trimmed, FILTER_VALIDATE_URL) !== false && str_starts_with($trimmed, 'https://');
                    $isManagedPath = preg_match('/^images\/banks\/[a-zA-Z0-9._-]+$/', $trimmed) === 1;

                    if (! $isHttpsUrl && ! $isManagedPath) {
                        $fail('Logo bank harus berupa URL HTTPS valid atau path upload bank yang sah.');
                    }
                },
            ],
            'bank_accounts.*.logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function invitationAttributes(): array
    {
        $excluded = ['events', 'co_hosts', 'bank_accounts'];

        if (! $this->user()?->hasPermission(Permission::SetPrimaryInvitation)) {
            $excluded[] = 'is_primary';
        }

        return collect($this->validated())
            ->except($excluded)
            ->all();
    }

    /**
     * @return array<string, UploadedFile|null>
     */
    public function uploadedMediaFiles(): array
    {
        return [
            'background_image' => $this->file('background_image'),
            'og_image' => $this->file('og_image'),
            'groom_photo' => $this->file('groom_photo'),
            'bride_photo' => $this->file('bride_photo'),
            'music_file' => $this->file('music_file'),
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function sectionCollections(): array
    {
        $bankAccounts = [];
        $rawBanks = $this->input('bank_accounts', []);

        if (is_array($rawBanks)) {
            foreach ($rawBanks as $index => $account) {
                if (! is_array($account)) {
                    continue;
                }
                $account['logo_file'] = $this->file("bank_accounts.{$index}.logo_file");
                $bankAccounts[] = $account;
            }
        }

        return [
            'events' => is_array($this->input('events')) ? array_values($this->input('events')) : [],
            'co_hosts' => is_array($this->input('co_hosts')) ? array_values($this->input('co_hosts')) : [],
            'bank_accounts' => $bankAccounts,
        ];
    }
}

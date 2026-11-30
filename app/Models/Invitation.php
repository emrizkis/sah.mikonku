<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invitation extends Model
{
    use HasFactory;
    use HasPublicUlid;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'title',
        'status',
        'is_primary',
        'og_title',
        'og_description',
        'og_image_path',
        'primary_color',
        'accent_color',
        'background_color',
        'background_image_path',
        'music_path',
        'music_autoplay',
        'cover_subtitle',
        'cover_button_text',
        'quote_arabic',
        'quote_translation',
        'quote_source',
        'bismillah_arabic',
        'opening_greeting',
        'opening_text',
        'groom_short_name',
        'groom_full_name',
        'groom_parent_info',
        'groom_photo_path',
        'bride_short_name',
        'bride_full_name',
        'bride_parent_info',
        'bride_photo_path',
        'countdown_target_at',
        'venue_name',
        'venue_address',
        'maps_url',
        'maps_embed_url',
        'gift_enabled',
        'gift_title',
        'gift_description',
        'rsvp_enabled',
        'rsvp_description',
        'closing_title',
        'closing_text',
        'closing_greeting',
        'closing_signature_label',
        'whatsapp_template',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'is_primary' => 'boolean',
            'music_autoplay' => 'boolean',
            'countdown_target_at' => 'datetime',
            'gift_enabled' => 'boolean',
            'rsvp_enabled' => 'boolean',
        ];
    }

    /**
     * @return HasMany<InvitationEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(InvitationEvent::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<InvitationCoHost, $this>
     */
    public function coHosts(): HasMany
    {
        return $this->hasMany(InvitationCoHost::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<InvitationBankAccount, $this>
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(InvitationBankAccount::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<InvitationGuest, $this>
     */
    public function guests(): HasMany
    {
        return $this->hasMany(InvitationGuest::class)->orderBy('name');
    }

    /**
     * @return HasMany<InvitationRsvp, $this>
     */
    public function rsvps(): HasMany
    {
        return $this->hasMany(InvitationRsvp::class)->latest('created_at');
    }

    /**
     * @return HasMany<InvitationRsvp, $this>
     */
    public function visibleRsvps(): HasMany
    {
        return $this->hasMany(InvitationRsvp::class)
            ->where('is_visible', true)
            ->latest('created_at');
    }

    /**
     * @param  Builder<Invitation>  $query
     * @return Builder<Invitation>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', InvitationStatus::Published);
    }

    public function getCoupleDisplayNameAttribute(): string
    {
        return "{$this->groom_short_name} & {$this->bride_short_name}";
    }
}

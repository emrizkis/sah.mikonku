<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    protected $model = Invitation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $groom = fake()->firstNameMale();
        $bride = fake()->firstNameFemale();
        $slug = Str::slug("{$groom}-{$bride}-".fake()->unique()->numberBetween(100, 999));

        return [
            'slug' => $slug,
            'title' => "Undangan Pernikahan {$groom} & {$bride}",
            'status' => InvitationStatus::Published,
            'is_primary' => false,
            'og_title' => "The Wedding of {$groom} & {$bride}",
            'og_description' => 'Klik untuk melihat detail undangan dan memberikan doa restu.',
            'primary_color' => '#5d6d53',
            'accent_color' => '#d4af37',
            'background_color' => '#e9ece6',
            'cover_subtitle' => 'THE WEDDING OF',
            'cover_button_text' => 'Buka Undangan',
            'groom_short_name' => $groom,
            'groom_full_name' => "{$groom} ".fake()->lastName(),
            'groom_parent_info' => "Putra Pertama dari\nBapak Ahmad & Ibu Siti",
            'bride_short_name' => $bride,
            'bride_full_name' => "{$bride} ".fake()->lastName(),
            'bride_parent_info' => "Putri Pertama dari\nBapak Budi & Ibu Rina",
            'countdown_target_at' => now()->addMonths(2),
            'venue_name' => 'Gedung Serbaguna',
            'venue_address' => 'Jl. Merdeka No. 10, Jakarta',
            'gift_enabled' => true,
            'gift_title' => 'Wedding Gift',
            'rsvp_enabled' => true,
            'closing_title' => 'Terima Kasih',
            'closing_signature_label' => 'Kami yang berbahagia,',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => InvitationStatus::Draft,
        ]);
    }

    public function primary(): static
    {
        return $this->state(fn (): array => [
            'is_primary' => true,
        ]);
    }
}

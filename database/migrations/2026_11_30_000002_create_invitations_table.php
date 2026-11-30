<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title');
            $table->string('status', 20)->default(InvitationStatus::Draft->value)->index();
            $table->boolean('is_primary')->default(false)->index();

            // SEO / Open Graph (WhatsApp Preview)
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image_path', 500)->nullable();

            // Theme & Media Assets
            $table->string('primary_color', 20)->default('#5d6d53');
            $table->string('accent_color', 20)->default('#d4af37');
            $table->string('background_color', 20)->default('#e9ece6');
            $table->string('background_image_path', 500)->nullable();
            $table->string('music_path', 500)->nullable();
            $table->boolean('music_autoplay')->default(true);

            // Cover Section
            $table->string('cover_subtitle')->default('THE WEDDING OF');
            $table->string('cover_button_text')->default('Buka Undangan');

            // Quote / Religious Verse Section
            $table->text('quote_arabic')->nullable();
            $table->text('quote_translation')->nullable();
            $table->string('quote_source')->nullable();

            // Opening & Couple Profile Section
            $table->string('bismillah_arabic')->nullable();
            $table->string('opening_greeting')->nullable();
            $table->text('opening_text')->nullable();
            $table->string('groom_short_name');
            $table->string('groom_full_name');
            $table->text('groom_parent_info')->nullable();
            $table->string('groom_photo_path', 500)->nullable();
            $table->string('bride_short_name');
            $table->string('bride_full_name');
            $table->text('bride_parent_info')->nullable();
            $table->string('bride_photo_path', 500)->nullable();

            // Countdown & Main Venue
            $table->dateTime('countdown_target_at')->nullable();
            $table->string('venue_name')->nullable();
            $table->text('venue_address')->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->text('maps_embed_url')->nullable();

            // Gift Section
            $table->boolean('gift_enabled')->default(true);
            $table->string('gift_title')->default('Wedding Gift');
            $table->text('gift_description')->nullable();

            // RSVP Section
            $table->boolean('rsvp_enabled')->default(true);
            $table->text('rsvp_description')->nullable();

            // Closing Section
            $table->string('closing_title')->default('Terima Kasih');
            $table->text('closing_text')->nullable();
            $table->string('closing_greeting')->nullable();
            $table->string('closing_signature_label')->default('Kami yang berbahagia,');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_guests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invitation_id')->constrained('invitations')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('group_label', 100)->nullable();
            $table->boolean('is_sent')->default(false);
            $table->timestamps();

            $table->index(['invitation_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_guests');
    }
};

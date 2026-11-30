<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_guests', function (Blueprint $table): void {
            $table->foreignId('created_by')
                ->nullable()
                ->after('is_sent')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['invitation_id', 'created_by']);
        });
    }

    public function down(): void
    {
        Schema::table('invitation_guests', function (Blueprint $table): void {
            $table->dropIndex(['invitation_id', 'created_by']);
            $table->dropConstrainedForeignId('created_by');
        });
    }
};

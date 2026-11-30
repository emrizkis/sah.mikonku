<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'users',
        'roles',
        'invitations',
        'invitation_guests',
        'invitation_rsvps',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->char('ulid', 26)->nullable()->after('id');
            });

            DB::table($tableName)
                ->select('id')
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($tableName): void {
                    foreach ($rows as $row) {
                        DB::table($tableName)
                            ->where('id', $row->id)
                            ->update(['ulid' => (string) Str::ulid()]);
                    }
                });

            Schema::table($tableName, function (Blueprint $table): void {
                $table->char('ulid', 26)->nullable(false)->change();
                $table->unique('ulid');
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropUnique(['ulid']);
                $table->dropColumn('ulid');
            });
        }
    }
};

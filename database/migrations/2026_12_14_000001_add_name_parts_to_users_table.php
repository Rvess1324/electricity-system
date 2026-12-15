<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds first, middle and last name. The existing `name` column is kept as the
 * full name, so logins, teams, notifications and every list keep working.
 *
 * Rollback: dropping the three columns loses nothing, because `name` still
 * holds the full name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 100)->nullable()->after('name');
            $table->string('middle_name', 100)->nullable()->after('first_name');
            $table->string('last_name', 100)->nullable()->after('middle_name');
        });

        // Best-effort split of existing names: first word, last word, the rest in between.
        // A one-word name only fills first_name; the user is asked for a last name on next save.
        DB::table('users')->orderBy('id')->each(function ($user) {
            $parts = preg_split('/\s+/', trim((string) $user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if ($parts === []) {
                return;
            }

            $first = array_shift($parts);
            $last = $parts === [] ? null : array_pop($parts);

            DB::table('users')->where('id', $user->id)->update([
                'first_name' => mb_substr($first, 0, 100),
                'middle_name' => $parts === [] ? null : mb_substr(implode(' ', $parts), 0, 100),
                'last_name' => $last === null ? null : mb_substr($last, 0, 100),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'middle_name', 'last_name']);
        });
    }
};

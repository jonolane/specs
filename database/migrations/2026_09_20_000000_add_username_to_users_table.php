<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Adds the public @handle. One-time data backfill lives here (rather than a seeder) so
     * existing accounts get a handle automatically on deploy — Laravel Cloud runs migrations
     * but not seeders. Column is added nullable, every existing user is backfilled, then the
     * unique index is applied.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
        });

        User::whereNull('username')->get()->each(function (User $user) {
            $base = $user->is_guest ? null : ($user->name ?: Str::before((string) $user->email, '@'));
            $user->username = User::generateUniqueUsername($base);
            $user->save();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Social layer (Phase 1): optional public bio + a flag to remember that the owner dismissed the
// "finish your profile" card. Both additive and nullable/defaulted — no backfill needed.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('bio')->nullable()->after('username');
            $table->boolean('profile_prompt_dismissed')->default(false)->after('bio');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bio', 'profile_prompt_dismissed']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Unguessable public share handle. Nullable: new specs get one on create; existing specs get one
        // lazily the first time they're shared (Spec::ensureShareToken) — no data backfill needed.
        Schema::table('specs', function (Blueprint $table) {
            $table->string('share_token', 24)->nullable()->unique()->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->dropColumn('share_token');
        });
    }
};

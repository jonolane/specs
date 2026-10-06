<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Auto-derived style tags ("Sour", "Boozy", "Spritz"…). Additive + nullable:
     * existing rows are untouched until backfilled, and the whole feature can be
     * hidden via config('specs.auto_tags') without touching the data.
     */
    public function up(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->json('tags')->nullable()->after('base_spirit');
        });

        Schema::table('drinks', function (Blueprint $table) {
            $table->json('tags')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->dropColumn('tags');
        });

        Schema::table('drinks', function (Blueprint $table) {
            $table->dropColumn('tags');
        });
    }
};

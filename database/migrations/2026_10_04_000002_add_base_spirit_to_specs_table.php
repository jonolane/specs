<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Derived base spirit for a spec (the first ingredient's spirit type).
     * Persisted on save to power future home-feed grouping.
     */
    public function up(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->string('base_spirit')->nullable()->after('glass');
        });
    }

    public function down(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->dropColumn('base_spirit');
        });
    }
};

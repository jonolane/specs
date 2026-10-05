<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Canonical drinks — the recipe identity ("Old Fashioned") that many specs
     * share. Additive: specs link to a drink via a nullable drink_id (next
     * migration); nothing about existing spec data changes.
     */
    public function up(): void
    {
        Schema::create('drinks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('match_key')->index();        // normalized name, for grouping/matching
            $table->json('aliases')->nullable();         // alternate normalized names
            $table->string('category')->nullable();      // representative category (from its specs)
            $table->unsignedInteger('specs_count')->default(0); // public specs linked — denormalized
            $table->timestamps();

            $table->index(['specs_count']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drinks');
    }
};

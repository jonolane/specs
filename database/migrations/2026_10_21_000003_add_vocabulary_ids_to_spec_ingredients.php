<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Additive + nullable: existing rows keep their spirit_type/bottle strings untouched. The
        // strings stay as a display cache; these FKs link each row to its canonical vocabulary entry.
        Schema::table('spec_ingredients', function (Blueprint $table) {
            $table->foreignId('ingredient_id')->nullable()->constrained('ingredients')->nullOnDelete();
            $table->foreignId('bottle_id')->nullable()->constrained('bottles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spec_ingredients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ingredient_id');
            $table->dropConstrainedForeignId('bottle_id');
        });
    }
};

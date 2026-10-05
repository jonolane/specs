<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link each spec to its canonical drink. Nullable + nullOnDelete so existing
     * specs are untouched until backfilled, and deleting a drink never deletes a spec.
     */
    public function up(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->foreignId('drink_id')->nullable()->after('user_id')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('drink_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rework spec_ingredients from a free-text measure/name pair into the
     * structured shape the New Spec form produces (amount + unit + spirit type
     * + optional specific bottle). The feature is still pre-release with no
     * production data, so the old columns are simply dropped.
     */
    public function up(): void
    {
        Schema::table('spec_ingredients', function (Blueprint $table) {
            $table->decimal('amount', 6, 3)->nullable()->after('spec_id');
            $table->string('unit')->nullable()->after('amount');
            $table->string('spirit_type')->nullable()->after('unit');
            $table->string('bottle')->nullable()->after('spirit_type');
            $table->boolean('is_custom')->default(false)->after('bottle');
        });

        Schema::table('spec_ingredients', function (Blueprint $table) {
            $table->dropColumn(['measure', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('spec_ingredients', function (Blueprint $table) {
            $table->string('measure')->nullable()->after('spec_id');
            $table->string('name')->default('')->after('measure');
        });

        Schema::table('spec_ingredients', function (Blueprint $table) {
            $table->dropColumn(['amount', 'unit', 'spirit_type', 'bottle', 'is_custom']);
        });
    }
};

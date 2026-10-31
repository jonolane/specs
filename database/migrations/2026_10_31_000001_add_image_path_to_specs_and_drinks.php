<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A spec's own photo (user upload). Null → falls back to the canonical drink image.
        Schema::table('specs', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('glass');
        });

        // The canonical, admin-curated image for a drink — the fallback every spec of that
        // drink inherits when it has no photo of its own. May hold a disk path or an absolute URL.
        Schema::table('drinks', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('specs', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
        Schema::table('drinks', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};

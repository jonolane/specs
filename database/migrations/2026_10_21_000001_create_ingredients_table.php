<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');                 // canonical display name, e.g. "Aperol"
            $table->string('key')->unique();        // lowercased+collapsed name, for matching/dedup
            $table->string('kind')->nullable();     // spirit|bitters|syrup|juice|top|count|other
            $table->boolean('is_proprietary')->default(false); // name IS the product (disable bottle)
            $table->boolean('verified')->default(false);       // only verified names are suggested
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};

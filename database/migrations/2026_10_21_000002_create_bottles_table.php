<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bottles', function (Blueprint $table) {
            $table->id();
            $table->string('name');                 // canonical brand, e.g. "Tanqueray"
            $table->string('key')->unique();        // lowercased+collapsed name
            $table->foreignId('ingredient_id')->nullable()->constrained('ingredients')->nullOnDelete(); // brand of
            $table->boolean('verified')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bottles');
    }
};

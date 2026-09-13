<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('category')->nullable();
            $table->string('glass')->nullable();
            $table->string('method')->nullable();
            $table->string('garnish')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_public')->default(false);
            $table->unsignedInteger('saves_count')->default(0);
            $table->timestamps();

            $table->index(['is_public', 'saves_count']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('specs');
    }
};

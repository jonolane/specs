<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Social layer (Phase 2): a spec sent from one user to another — the durable "Sent to you"
// inbox record (with an optional note + a read indicator). Additive.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spec_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('spec_id')->constrained()->cascadeOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spec_sends');
    }
};

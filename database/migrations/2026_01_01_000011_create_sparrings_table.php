<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sparrings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sport_id')->constrained()->restrictOnDelete();
            $table->string('level', 20); // pemula | menengah | mahir
            $table->unsignedSmallInteger('players_needed')->default(1);
            $table->unsignedInteger('cost_share')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('open'); // open | matched | closed | cancelled
            $table->timestamps();

            $table->index(['status', 'sport_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sparrings');
    }
};

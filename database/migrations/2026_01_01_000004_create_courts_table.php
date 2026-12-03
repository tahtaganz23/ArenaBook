<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sport_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('floor_type', 60)->nullable();
            $table->unsignedInteger('price_per_hour');
            $table->unsignedInteger('peak_price')->nullable();
            $table->time('peak_start_time')->nullable();
            $table->time('peak_end_time')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['venue_id', 'sport_id']);
            $table->index('price_per_hour');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};

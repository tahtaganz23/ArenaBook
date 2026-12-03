<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('address');
            $table->string('city', 80)->index();
            $table->text('description')->nullable();
            $table->json('facilities')->nullable();
            $table->string('photo')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected | inactive
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venues');
    }
};

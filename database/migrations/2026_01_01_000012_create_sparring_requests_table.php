<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sparring_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sparring_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('team_name', 100)->nullable();
            $table->string('message')->nullable();
            $table->string('status', 20)->default('pending'); // pending | accepted | rejected
            $table->timestamps();

            // BR-05: tidak boleh mengajukan dua kali pada sparring yang sama
            $table->unique(['sparring_id', 'user_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sparring_requests');
    }
};

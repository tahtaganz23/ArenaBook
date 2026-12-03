<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sparrings', function (Blueprint $table) {
            $table->string('team_name', 100)->nullable()->after('creator_id');
            $table->string('match_score', 40)->nullable()->after('status');
            $table->unsignedTinyInteger('sportsmanship_rating')->nullable()->after('match_score');
        });
    }

    public function down(): void
    {
        Schema::table('sparrings', function (Blueprint $table) {
            $table->dropColumn(['team_name', 'match_score', 'sportsmanship_rating']);
        });
    }
};

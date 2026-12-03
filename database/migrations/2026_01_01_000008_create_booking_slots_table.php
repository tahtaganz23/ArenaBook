<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris = satu jam yang dikunci oleh pemesanan AKTIF.
 * Unique constraint inilah yang menjamin tidak ada double-booking (BR-01).
 * Baris harus DIHAPUS saat booking cancelled / expired agar slot bebas lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->timestamps();

            $table->unique(['court_id', 'date', 'start_time'], 'booking_slots_unique_slot');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};

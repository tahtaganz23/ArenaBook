<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Ulasan hanya untuk booking completed, satu per booking (BR-06).
 */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $comments = [
            'Lapangan bersih dan nyaman, pelayanan ramah.',
            'Harga sesuai, lantai bagus.',
            'Pencahayaan kurang di sore hari, selebihnya oke.',
            'Pasti main lagi di sini.',
            'Fasilitas lengkap, parkir luas.',
            null,
        ];

        $bookings = DB::table('bookings')
            ->join('courts', 'courts.id', '=', 'bookings.court_id')
            ->where('bookings.status', 'completed')
            ->select('bookings.id', 'bookings.user_id', 'courts.venue_id')
            ->get();

        foreach ($bookings as $b) {
            if (random_int(1, 100) > 60) {
                continue;
            }

            DB::table('reviews')->insert([
                'booking_id' => $b->id,
                'user_id' => $b->user_id,
                'venue_id' => $b->venue_id,
                'rating' => [3, 4, 4, 5, 5, 5][array_rand([0, 1, 2, 3, 4, 5])],
                'comment' => $comments[array_rand($comments)],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}

<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class ReviewService
{
    /**
     * @param  array{rating: int|string, comment: string}  $data
     */
    public function createReview(User $player, Booking $booking, array $data): Review
    {
        return DB::transaction(function () use ($player, $booking, $data): Review {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($player)->authorize('review', $lockedBooking);

            $lockedBooking->load('court.venue.owner');
            $review = Review::create([
                'booking_id' => $lockedBooking->id,
                'user_id' => $player->id,
                'venue_id' => $lockedBooking->court->venue_id,
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'],
            ]);

            $owner = $lockedBooking->court->venue->owner;
            if ($owner) {
                $owner->notify(new ArenaNotification(
                    'Ulasan Baru untuk Venue',
                    "{$player->name} memberikan ulasan untuk pemesanan {$lockedBooking->code}.",
                    'review',
                    Route::has('owner.dashboard') ? route('owner.dashboard') : null
                ));
            }

            return $review;
        });
    }
}

<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $user->id === $booking->user_id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->id !== $booking->user_id || ! $user->isPlayer()) {
            return false;
        }

        if (! in_array($booking->status, Booking::ACTIVE_STATUSES, true)) {
            return false;
        }

        if ($booking->status === Booking::STATUS_CONFIRMED) {
            return $booking->isCancellable();
        }

        return true;
    }

    public function uploadPayment(User $user, Booking $booking): bool
    {
        if ($user->id !== $booking->user_id || ! $user->isPlayer()) {
            return false;
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            return false;
        }

        if ($booking->expires_at && $booking->expires_at->lte(now())) {
            return false;
        }

        return true;
    }

    public function createSparring(User $user, Booking $booking): bool
    {
        return $user->id === $booking->user_id
            && $user->isPlayer()
            && $booking->canCreateSparring();
    }

    public function review(User $user, Booking $booking): bool
    {
        return $user->id === $booking->user_id
            && $user->isPlayer()
            && $booking->canBeReviewed();
    }

    public function verifyPayment(User $user, Booking $booking): bool
    {
        $booking->loadMissing('court.venue');

        return $user->isOwner()
            && $booking->court?->venue?->owner_id === $user->id
            && $booking->status === Booking::STATUS_PAID;
    }
}

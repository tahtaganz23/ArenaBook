<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Booking;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(
        StoreReviewRequest $request,
        Booking $booking,
        ReviewService $reviewService,
    ): RedirectResponse {
        $reviewService->createReview(
            $request->user(),
            $booking,
            $request->validated()
        );

        return redirect()
            ->route('player.workspace')
            ->with('success', "Ulasan untuk pemesanan {$booking->code} berhasil dikirim.");
    }
}

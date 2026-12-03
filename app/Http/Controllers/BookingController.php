<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validated();
        $court = Court::with('venue')->findOrFail($data['court_id']);

        $booking = $bookingService->createBooking(
            $request->user(),
            $court,
            $data['date'],
            $data['hours']
        );

        return back()
            ->with('booking_created_code', $booking->code)
            ->with('success', "Slot terkunci sementara ({$booking->code}). Selesaikan pembayaran dalam 60 menit.");
    }
}

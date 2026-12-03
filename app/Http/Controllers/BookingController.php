<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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

        return redirect()
            ->route('player.workspace')
            ->with('booking_created_code', $booking->code)
            ->with('success', "Slot terkunci sementara ({$booking->code}). Selesaikan pembayaran dalam 60 menit.");
    }

    public function cancel(CancelBookingRequest $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validated();

        $bookingService->cancelBooking(
            $request->user(),
            $booking,
            $data['cancel_reason'] ?? null
        );

        return redirect()
            ->route('player.workspace')
            ->with('success', "Pemesanan {$booking->code} berhasil dibatalkan.");
    }

    public function receipt(Booking $booking): View
    {
        $this->authorize('view', $booking);

        abort_unless(
            in_array($booking->status, [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED], true),
            403,
            'Bukti booking hanya tersedia untuk pemesanan terkonfirmasi atau selesai.'
        );

        $booking->load(['user', 'court.venue', 'court.sport', 'payment']);

        return view('player.receipt', compact('booking'));
    }
}

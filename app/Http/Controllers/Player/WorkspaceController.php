<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expireStaleBookingsForCourtDate();

        $status = $request->string('status')->toString() ?: 'all';
        $allowedStatuses = ['all', ...[
            Booking::STATUS_PENDING,
            Booking::STATUS_PAID,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_COMPLETED,
            Booking::STATUS_CANCELLED,
            Booking::STATUS_EXPIRED,
        ]];
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $tab = $request->string('tab')->toString() ?: 'bookings';
        if (! in_array($tab, ['bookings', 'sparrings'], true)) {
            $tab = 'bookings';
        }

        $user = $request->user();

        $bookings = $user->bookings()
            ->with([
                'court.venue',
                'court.sport',
                'payment',
                'sparring.requests.user',
                'review',
            ])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        $myCreatedSparrings = $user->sparrings()
            ->with(['sport', 'booking.court.venue', 'requests.user'])
            ->latest()
            ->get();

        $myOutgoingRequests = $user->sparringRequests()
            ->with(['sparring.sport', 'sparring.creator', 'sparring.booking.court.venue'])
            ->latest()
            ->get();

        $bookingCount = $user->bookings()->count();

        return view('player.workspace', compact(
            'status',
            'tab',
            'bookings',
            'myCreatedSparrings',
            'myOutgoingRequests',
            'bookingCount',
        ));
    }
}

<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request, BookingService $bookingService): Response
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

        return Inertia::render('player/Workspace', [
            'status' => $status,
            'tab' => $tab,
            'bookingCount' => $bookingCount,
            'bookings' => $bookings->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'code' => $booking->code,
                'date' => $booking->date->toDateString(),
                'start_time' => substr($booking->start_time, 0, 5),
                'end_time' => substr($booking->end_time, 0, 5),
                'total_price' => (int) $booking->total_price,
                'status' => $booking->status,
                'expires_at' => $booking->expires_at?->toIso8601String(),
                'court' => [
                    'name' => $booking->court?->name,
                    'venue_name' => $booking->court?->venue?->name,
                    'sport' => $booking->court?->sport?->name,
                ],
                'can_cancel' => $booking->isCancellable(),
                'can_review' => $booking->canBeReviewed(),
                'can_create_sparring' => $booking->canCreateSparring(),
                'payment_status' => $booking->payment?->status,
            ])->values(),
            'createdSparrings' => $myCreatedSparrings->map(fn ($sparring): array => [
                'id' => $sparring->id,
                'status' => $sparring->status,
                'level' => $sparring->level,
                'players_needed' => $sparring->players_needed,
                'team_name' => $sparring->team_name,
                'sport' => $sparring->sport?->name,
                'venue_name' => $sparring->booking?->court?->venue?->name,
                'court_name' => $sparring->booking?->court?->name,
                'request_count' => $sparring->requests->count(),
            ])->values(),
            'outgoingRequests' => $myOutgoingRequests->map(fn ($request): array => [
                'id' => $request->id,
                'status' => $request->status,
                'team_name' => $request->team_name,
                'sparring_status' => $request->sparring?->status,
                'sport' => $request->sparring?->sport?->name,
                'venue_name' => $request->sparring?->booking?->court?->venue?->name,
            ])->values(),
        ]);
    }
}

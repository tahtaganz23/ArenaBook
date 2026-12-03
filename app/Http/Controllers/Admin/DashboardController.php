<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Sparring;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab')->toString();
        $tab = in_array($tab, ['stats', 'venues', 'users', 'sparrings'], true) ? $tab : 'stats';

        $stats = [
            'users' => User::count(),
            'venues' => Venue::count(),
            'approved_venues' => Venue::where('status', Venue::STATUS_APPROVED)->count(),
            'pending_venues' => Venue::where('status', Venue::STATUS_PENDING)->count(),
            'bookings' => Booking::count(),
            'sparrings' => Sparring::count(),
            'volume' => Booking::whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])->sum('total_price'),
        ];

        $pendingVenues = Venue::query()
            ->where('status', Venue::STATUS_PENDING)
            ->with('owner:id,name,email')
            ->withCount('courts')
            ->oldest()
            ->limit(5)
            ->get();

        $search = trim($request->string('q')->toString());
        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('role', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15, ['*'], 'users_page')
            ->withQueryString();

        $venues = Venue::query()
            ->with('owner:id,name,email')
            ->withCount('courts')
            ->latest()
            ->paginate(15, ['*'], 'venues_page')
            ->withQueryString();

        $sparrings = Sparring::query()
            ->with(['sport', 'creator:id,name', 'booking.court.venue'])
            ->latest()
            ->paginate(15, ['*'], 'sparrings_page')
            ->withQueryString();

        return view('admin.dashboard', compact(
            'tab',
            'stats',
            'pendingVenues',
            'users',
            'venues',
            'sparrings',
            'search',
        ));
    }
}

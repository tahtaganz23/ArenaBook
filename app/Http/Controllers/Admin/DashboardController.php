<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Sparring;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString();
        $tab = in_array($tab, ['stats', 'venues', 'users', 'sparrings'], true) ? $tab : 'stats';

        $venueStatusCounts = Venue::query()
            ->select('status')
            ->selectRaw('count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $stats = [
            'users' => (int) User::count(),
            'venues' => (int) Venue::count(),
            'approved_venues' => (int) ($venueStatusCounts[Venue::STATUS_APPROVED] ?? 0),
            'pending_venues' => (int) ($venueStatusCounts[Venue::STATUS_PENDING] ?? 0),
            'bookings' => (int) Booking::count(),
            'sparrings' => (int) Sparring::count(),
            'volume' => (int) Booking::whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])->sum('total_price'),
        ];

        $pendingVenues = $tab === 'stats'
            ? Venue::query()
                ->where('status', Venue::STATUS_PENDING)
                ->with('owner:id,name,email')
                ->withCount('courts')
                ->oldest()
                ->limit(5)
                ->get()
            : collect();

        $search = trim($request->string('q')->toString());
        $users = $tab === 'users'
            ? User::query()
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($subQuery) use ($search): void {
                        $subQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('role', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(15, ['id', 'name', 'email', 'role', 'is_active', 'created_at'], 'users_page')
                ->withQueryString()
            : null;

        $venues = $tab === 'venues'
            ? Venue::query()
                ->with('owner:id,name,email')
                ->withCount('courts')
                ->latest()
                ->paginate(15, ['id', 'owner_id', 'name', 'address', 'city', 'description', 'photo', 'status', 'created_at'], 'venues_page')
                ->withQueryString()
            : null;

        $sparrings = $tab === 'sparrings'
            ? Sparring::query()
                ->with(['sport', 'creator:id,name', 'booking.court.venue'])
                ->latest()
                ->paginate(15, ['id', 'booking_id', 'creator_id', 'sport_id', 'team_name', 'level', 'players_needed', 'note', 'status', 'created_at'], 'sparrings_page')
                ->withQueryString()
            : null;

        return Inertia::render('admin/Dashboard', [
            'tab' => $tab,
            'stats' => $stats,
            'venueStatusCounts' => [
                'approved' => (int) ($venueStatusCounts[Venue::STATUS_APPROVED] ?? 0),
                'pending' => (int) ($venueStatusCounts[Venue::STATUS_PENDING] ?? 0),
                'rejected' => (int) ($venueStatusCounts[Venue::STATUS_REJECTED] ?? 0),
                'inactive' => (int) ($venueStatusCounts[Venue::STATUS_INACTIVE] ?? 0),
            ],
            'pendingVenues' => $pendingVenues->map(fn (Venue $venue): array => $this->venueData($venue))->values(),
            'venues' => $venues?->getCollection()->map(fn (Venue $venue): array => $this->venueData($venue))->values() ?? [],
            'venuesPagination' => $this->paginationData($venues),
            'users' => $users?->getCollection()->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
                'joined_at' => $user->created_at?->toDateString(),
                'can_change_status' => ! $user->isAdmin() && $user->id !== $request->user()->id,
            ])->values() ?? [],
            'usersPagination' => $this->paginationData($users),
            'sparrings' => $sparrings?->getCollection()->map(fn (Sparring $sparring): array => [
                'id' => $sparring->id,
                'team_name' => filled($sparring->team_name)
                    ? $sparring->team_name
                    : ($sparring->creator?->name ? "Tim {$sparring->creator->name}" : 'Tim tanpa nama'),
                'sport' => $sparring->sport?->name,
                'level' => $sparring->level,
                'players_needed' => $sparring->players_needed,
                'status' => $sparring->status,
                'can_moderate' => in_array($sparring->status, [Sparring::STATUS_OPEN, Sparring::STATUS_MATCHED], true),
                'creator' => $sparring->creator?->name,
                'note' => $sparring->note,
                'booking' => $sparring->booking ? [
                    'code' => $sparring->booking->code,
                    'date' => $sparring->booking->date->toDateString(),
                    'start_time' => substr((string) $sparring->booking->start_time, 0, 5),
                    'end_time' => substr((string) $sparring->booking->end_time, 0, 5),
                    'court' => $sparring->booking->court?->name,
                    'venue' => $sparring->booking->court?->venue?->name,
                    'city' => $sparring->booking->court?->venue?->city,
                ] : null,
            ])->values() ?? [],
            'sparringsPagination' => $this->paginationData($sparrings),
            'search' => $search,
        ]);
    }

    private function venueData(Venue $venue): array
    {
        return [
            'id' => $venue->id,
            'name' => $venue->name,
            'address' => $venue->address,
            'city' => $venue->city,
            'description' => $venue->description,
            'photo_url' => $venue->photo_url,
            'status' => $venue->status,
            'courts_count' => (int) $venue->courts_count,
            'owner' => [
                'name' => $venue->owner?->name,
                'email' => $venue->owner?->email,
            ],
            'created_at' => $venue->created_at?->toDateString(),
        ];
    }

    private function paginationData(?LengthAwarePaginator $paginator): ?array
    {
        if (! $paginator) {
            return null;
        }

        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'prev_page_url' => $paginator->previousPageUrl(),
            'next_page_url' => $paginator->nextPageUrl(),
        ];
    }
}

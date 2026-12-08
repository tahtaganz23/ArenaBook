<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Sport;
use App\Models\Venue;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VenueController extends Controller
{
    public function index(Request $request): Response
    {
        $sport = $request->string('sport')->toString() ?: 'all';
        $city = $request->string('city')->toString() ?: 'all';
        $maxPrice = $request->integer('max_price', 1000000);
        $maxPrice = max(50000, min(2000000, $maxPrice));
        $query = trim($request->string('q')->toString());

        $venuesQuery = Venue::approved()
            ->with(['courts' => fn ($q) => $q->active()->with('sport')])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->whereHas('courts', function (Builder $c) use ($sport, $maxPrice): void {
                $c->where('is_active', true)
                    ->where('price_per_hour', '<=', $maxPrice);
                if ($sport !== 'all') {
                    $c->whereHas('sport', fn (Builder $s) => $s->where('slug', $sport));
                }
            })
            ->when($city !== 'all', fn (Builder $q) => $q->where('city', $city))
            ->search($query !== '' ? $query : null)
            ->orderBy('id');

        $venues = $venuesQuery->paginate(4)->withQueryString();

        $sports = Sport::orderBy('id')->get();
        $cities = Venue::approved()->select('city')->distinct()->orderBy('city')->pluck('city');
        $venueItems = $venues->getCollection()->map(function (Venue $venue) use ($sport): array {
            $activeCourts = $venue->courts;
            $relevantCourts = $sport === 'all'
                ? $activeCourts
                : $activeCourts->filter(fn ($court) => $court->sport?->slug === $sport);

            $minimumPrice = $relevantCourts->min('price_per_hour') ?? $activeCourts->min('price_per_hour') ?? 0;
            $peakPrice = $relevantCourts
                ->map(fn ($court) => $court->peak_price ?: $court->price_per_hour)
                ->max() ?? $activeCourts
                ->map(fn ($court) => $court->peak_price ?: $court->price_per_hour)
                ->max() ?? 0;

            return [
                'id' => $venue->id,
                'name' => $venue->name,
                'slug' => $venue->slug,
                'address' => $venue->address,
                'city' => $venue->city,
                'photo_url' => $venue->photo_url,
                'facilities' => array_slice(is_array($venue->facilities) ? $venue->facilities : [], 0, 4),
                'sports' => $activeCourts->pluck('sport.name')->filter()->unique()->values()->all(),
                'court_count' => $activeCourts->count(),
                'minimum_price' => (int) $minimumPrice,
                'peak_price' => (int) $peakPrice,
                'rating' => $venue->reviews_count > 0 ? round((float) $venue->reviews_avg_rating, 1) : null,
                'review_count' => (int) $venue->reviews_count,
            ];
        })->values();

        return Inertia::render('venues/Index', [
            'venues' => $venueItems,
            'pagination' => [
                'current_page' => $venues->currentPage(),
                'last_page' => $venues->lastPage(),
                'per_page' => $venues->perPage(),
                'total' => $venues->total(),
                'from' => $venues->firstItem(),
                'to' => $venues->lastItem(),
            ],
            'sports' => $sports->map(fn (Sport $item): array => [
                'slug' => $item->slug,
                'name' => $item->name,
            ])->values(),
            'cities' => $cities->values(),
            'filters' => [
                'sport' => $sport,
                'city' => $city,
                'max_price' => $maxPrice,
                'q' => $query,
            ],
        ]);
    }

    public function show(Request $request, Venue $venue, BookingService $bookingService): Response
    {
        $user = $request->user();
        $canPreview = $venue->isApproved() || ($user && ($user->isAdmin() || $user->id === $venue->owner_id));
        abort_unless($canPreview, 404);

        $venue->load([
            'courts' => fn ($q) => $q->active()->with('sport')->orderBy('id'),
            'operatingHours',
            'reviews' => fn ($q) => $q->with('user:id,name')->latest(),
        ])->loadCount('reviews')->loadAvg('reviews', 'rating');

        $courts = $venue->courts;
        $requestedCourtId = $request->integer('court');
        $selectedCourt = $courts->firstWhere('id', $requestedCourtId) ?? $courts->first();

        $defaultDate = now()->addDay()->toDateString();
        $selectedDate = $request->string('date')->toString() ?: $defaultDate;
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) || $selectedDate < now()->toDateString()) {
            $selectedDate = $defaultDate;
        }

        $dateChoices = collect(range(0, 6))->map(function (int $offset): array {
            $dt = now()->copy()->addDays($offset);
            $dayName = OperatingHour::DAY_NAMES[$dt->dayOfWeek] ?? $dt->translatedFormat('l');

            return [
                'iso' => $dt->toDateString(),
                'day_short' => $offset === 0 ? 'Hari Ini' : ($offset === 1 ? 'Besok' : $dayName),
                'date_short' => $dt->translatedFormat('j M'),
                'full_label' => $dt->translatedFormat('D, j M Y'),
            ];
        })->values()->all();

        $initialSlots = $selectedCourt
            ? $bookingService->getCourtDaySlots($selectedCourt, $selectedDate)
            : [];

        $dayHours = $bookingService->getDayOperatingHours($venue->id, $selectedDate);

        $courtsPayload = $courts->map(fn (Court $c): array => [
            'id' => $c->id,
            'name' => $c->name,
            'sport' => $c->sport?->name ?? '-',
            'floor_type' => $c->floor_type ?? 'Standar Arena',
            'price_per_hour' => $c->price_per_hour,
            'peak_price' => $c->peak_price,
        ])->values()->all();

        return Inertia::render('venues/Show', [
            'venue' => [
                'id' => $venue->id,
                'name' => $venue->name,
                'slug' => $venue->slug,
                'address' => $venue->address,
                'city' => $venue->city,
                'description' => $venue->description,
                'facilities' => is_array($venue->facilities) ? $venue->facilities : [],
                'photo_url' => $venue->photo_url,
                'rating' => $venue->reviews_count > 0 ? round((float) $venue->reviews_avg_rating, 1) : null,
                'review_count' => (int) $venue->reviews_count,
                'reviews' => $venue->reviews->map(fn ($review): array => [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at?->toIso8601String(),
                    'user_name' => $review->user?->name,
                ])->values(),
            ],
            'courts' => $courtsPayload,
            'selectedCourtId' => $selectedCourt?->id,
            'selectedDate' => $selectedDate,
            'dateChoices' => $dateChoices,
            'initialSlots' => $initialSlots,
            'dayHours' => $dayHours,
        ]);
    }

    public function slots(Request $request, Venue $venue, BookingService $bookingService): JsonResponse
    {
        $user = $request->user();
        $canPreview = $venue->isApproved() || ($user && ($user->isAdmin() || $user->id === $venue->owner_id));
        abort_unless($canPreview, 404);

        $validated = $request->validate([
            'court_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $court = $venue->courts()->active()->where('id', $validated['court_id'])->firstOrFail();

        $slots = $bookingService->getCourtDaySlots($court, $validated['date']);
        $hoursInfo = $bookingService->getDayOperatingHours($venue->id, $validated['date']);
        $dateLabel = Carbon::parse($validated['date'])->locale('id')->translatedFormat('D, j M Y');

        return response()->json([
            'slots' => $slots,
            'operating_hours' => $hoursInfo,
            'date_label' => $dateLabel,
        ]);
    }
}

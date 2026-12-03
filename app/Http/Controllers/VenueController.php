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
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(Request $request): View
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

        return view('public.venues.index', compact(
            'venues',
            'sports',
            'cities',
            'sport',
            'city',
            'maxPrice',
            'query',
        ));
    }

    public function show(Request $request, Venue $venue, BookingService $bookingService): View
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

        return view('public.venues.show', compact(
            'venue',
            'courts',
            'courtsPayload',
            'selectedCourt',
            'selectedDate',
            'dateChoices',
            'initialSlots',
            'dayHours',
        ));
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

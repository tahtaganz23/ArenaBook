<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseSparringRequest;
use App\Http\Requests\StoreSparringRequest;
use App\Models\Booking;
use App\Models\Sparring;
use App\Models\Sport;
use App\Models\Venue;
use App\Services\SparringService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SparringController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: Sparring::STATUS_OPEN;
        $sport = $request->string('sport')->toString() ?: 'all';
        $level = $request->string('level')->toString() ?: 'all';
        $city = $request->string('city')->toString() ?: 'all';
        $recommended = $request->boolean('recommended');

        $user = $request->user();

        $sparringQuery = Sparring::query()
            ->with([
                'sport',
                'creator:id,name',
                'booking.court.venue',
                'requests' => fn ($q) => $q->select('id', 'sparring_id', 'user_id', 'team_name', 'status'),
            ])
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->when($status === Sparring::STATUS_OPEN, fn (Builder $q) => $q->upcoming())
            ->when($sport !== 'all', fn (Builder $q) => $q->whereHas('sport', fn (Builder $s) => $s->where('slug', $sport)))
            ->when($level !== 'all', fn (Builder $q) => $q->level($level))
            ->when($city !== 'all', fn (Builder $q) => $q->inCity($city));

        if ($recommended && $user && $user->isPlayer()) {
            $user->loadMissing('sportLevels');
            $fav = $user->sportLevels->firstWhere('is_favorite', true);
            $matchedLevels = $user->sportLevels->pluck('level', 'sport_id');

            $sparringQuery->where(function (Builder $q) use ($fav, $matchedLevels): void {
                if ($fav) {
                    $q->orWhere('sport_id', $fav->sport_id);
                }
                foreach ($matchedLevels as $sId => $lvl) {
                    $q->orWhere(function (Builder $sub) use ($sId, $lvl): void {
                        $sub->where('sport_id', $sId)->where('level', $lvl);
                    });
                }
            });
        }

        $sparrings = $sparringQuery->latest()->paginate(9)->withQueryString();

        $sports = Sport::orderBy('id')->get();
        $cities = Venue::approved()->select('city')->distinct()->orderBy('city')->pluck('city');

        $favSportName = null;
        if ($user && $user->isPlayer()) {
            $favRow = $user->sportLevels()->with('sport')->where('is_favorite', true)->first();
            $favSportName = $favRow?->sport?->name ?? $sports->first()?->name;
        }

        return view('public.sparrings.index', compact(
            'sparrings',
            'sports',
            'cities',
            'status',
            'sport',
            'level',
            'city',
            'recommended',
            'favSportName',
        ));
    }

    public function store(StoreSparringRequest $request, SparringService $sparringService): RedirectResponse
    {
        $data = $request->validated();
        $booking = Booking::with(['court.sport', 'sparring'])->findOrFail($data['booking_id']);
        $this->authorize('createSparring', $booking);

        $sparringService->createSparring($request->user(), $booking, $data);

        return redirect()
            ->route('player.workspace', ['tab' => 'sparrings'])
            ->with('success', 'Open Sparring berhasil dipublikasikan.');
    }

    public function close(CloseSparringRequest $request, Sparring $sparring, SparringService $sparringService): RedirectResponse
    {
        $data = $request->validated();

        $sparringService->closeSparring(
            $request->user(),
            $sparring,
            $data['match_score'],
            (int) $data['sportsmanship_rating']
        );

        return redirect()
            ->route('player.workspace', ['tab' => 'sparrings'])
            ->with('success', 'Hasil pertandingan tersimpan dan sparring ditutup.');
    }
}

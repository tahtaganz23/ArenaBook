<?php

namespace App\Http\Controllers;

use App\Models\Sparring;
use App\Models\Sport;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Builder;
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
}

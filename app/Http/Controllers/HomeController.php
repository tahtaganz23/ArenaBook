<?php

namespace App\Http\Controllers;

use App\Models\Sparring;
use App\Models\Sport;
use App\Models\Venue;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $approvedVenuesCount = Venue::approved()->count();

        $featuredVenues = Venue::approved()
            ->with(['courts' => fn ($q) => $q->active()->with('sport')])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderBy('id')
            ->limit(4)
            ->get();

        $cities = Venue::approved()
            ->select('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $sports = Sport::orderBy('id')->get();

        $openSparrings = Sparring::open()
            ->upcoming()
            ->with(['sport', 'creator', 'booking.court.venue'])
            ->latest()
            ->limit(3)
            ->get();

        return view('public.home', compact(
            'approvedVenuesCount',
            'featuredVenues',
            'cities',
            'sports',
            'openSparrings',
        ));
    }
}

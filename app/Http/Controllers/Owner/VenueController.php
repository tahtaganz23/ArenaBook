<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreCourtRequest;
use App\Http\Requests\Owner\StoreVenueRequest;
use App\Http\Requests\Owner\UpdateCourtRequest;
use App\Http\Requests\Owner\UpdateVenueRequest;
use App\Models\Court;
use App\Models\Venue;
use App\Services\OwnerManagementService;
use Illuminate\Http\RedirectResponse;

class VenueController extends Controller
{
    public function store(StoreVenueRequest $request, OwnerManagementService $management): RedirectResponse
    {
        $venue = $management->createVenue($request->user(), $request->validated());

        return redirect()->route('owner.dashboard', ['tab' => 'venues'])
            ->with('success', "Venue {$venue->name} berhasil didaftarkan dan menunggu persetujuan admin.");
    }

    public function update(
        UpdateVenueRequest $request,
        Venue $venue,
        OwnerManagementService $management,
    ): RedirectResponse {
        $management->updateVenue($request->user(), $venue, $request->validated());

        return redirect()->route('owner.dashboard', ['tab' => 'venues'])
            ->with('success', "Data venue {$venue->name} berhasil diperbarui.");
    }

    public function storeCourt(
        StoreCourtRequest $request,
        Venue $venue,
        OwnerManagementService $management,
    ): RedirectResponse {
        $court = $management->createCourt($request->user(), $venue, $request->validated());

        return redirect()->route('owner.dashboard', ['tab' => 'venues'])
            ->with('success', "Lapangan {$court->name} berhasil ditambahkan.");
    }

    public function updateCourt(
        UpdateCourtRequest $request,
        Venue $venue,
        Court $court,
        OwnerManagementService $management,
    ): RedirectResponse {
        $management->updateCourt($request->user(), $court, $request->validated());

        return redirect()->route('owner.dashboard', ['tab' => 'venues'])
            ->with('success', "Lapangan {$court->name} berhasil diperbarui.");
    }
}

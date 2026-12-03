<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreSlotBlockRequest;
use App\Http\Requests\Owner\UpdateOperatingHoursRequest;
use App\Models\SlotBlock;
use App\Models\Venue;
use App\Services\OwnerManagementService;
use Illuminate\Http\RedirectResponse;

class ScheduleController extends Controller
{
    public function updateHours(
        UpdateOperatingHoursRequest $request,
        Venue $venue,
        OwnerManagementService $management,
    ): RedirectResponse {
        $management->updateOperatingHours(
            $request->user(),
            $venue,
            $request->validated('hours')
        );

        return redirect()->route('owner.dashboard', [
            'tab' => 'schedule',
            'venue_id' => $venue->id,
        ])->with('success', "Jam operasional {$venue->name} berhasil disimpan.");
    }

    public function storeBlock(
        StoreSlotBlockRequest $request,
        OwnerManagementService $management,
    ): RedirectResponse {
        $management->createSlotBlock(
            $request->user(),
            \App\Models\Court::findOrFail($request->validated('court_id')),
            $request->validated()
        );

        return redirect()->route('owner.dashboard', ['tab' => 'schedule'])
            ->with('success', 'Slot berhasil diblokir.');
    }

    public function destroyBlock(
        \Illuminate\Http\Request $request,
        SlotBlock $slotBlock,
        OwnerManagementService $management,
    ): RedirectResponse {
        $management->deleteSlotBlock($request->user(), $slotBlock);

        return redirect()->route('owner.dashboard', ['tab' => 'schedule'])
            ->with('success', 'Blokir slot berhasil dihapus.');
    }
}

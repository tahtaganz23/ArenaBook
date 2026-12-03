<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateSparringRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Requests\Admin\UpdateVenueStatusRequest;
use App\Models\Sparring;
use App\Models\User;
use App\Models\Venue;
use App\Services\AdminManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function updateVenue(
        UpdateVenueStatusRequest $request,
        Venue $venue,
        AdminManagementService $management,
    ): RedirectResponse {
        $management->setVenueStatus($request->user(), $venue, $request->validated('status'));

        return redirect()->route('admin.dashboard', ['tab' => 'venues'])
            ->with('success', "Status venue {$venue->name} berhasil diperbarui.");
    }

    public function updateUser(
        UpdateUserStatusRequest $request,
        User $user,
        AdminManagementService $management,
    ): RedirectResponse {
        $management->setUserActive($request->user(), $user, (bool) $request->validated('is_active'));

        return redirect()->route('admin.dashboard', ['tab' => 'users'])
            ->with('success', 'Status akun pengguna berhasil diperbarui.');
    }

    public function cancelSparring(
        ModerateSparringRequest $request,
        Sparring $sparring,
        AdminManagementService $management,
    ): RedirectResponse {
        $management->cancelSparring($request->user(), $sparring, $request->validated('reason'));

        return redirect()->route('admin.dashboard', ['tab' => 'sparrings'])
            ->with('success', 'Postingan sparring dibatalkan dan peserta diberi notifikasi.');
    }
}

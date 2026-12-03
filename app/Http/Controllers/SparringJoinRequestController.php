<?php

namespace App\Http\Controllers;

use App\Http\Requests\RespondSparringRequestRequest;
use App\Http\Requests\StoreSparringRequestJoinRequest;
use App\Models\Sparring;
use App\Models\SparringRequest;
use App\Services\SparringService;
use Illuminate\Http\RedirectResponse;

class SparringJoinRequestController extends Controller
{
    public function store(
        StoreSparringRequestJoinRequest $request,
        Sparring $sparring,
        SparringService $sparringService,
    ): RedirectResponse {
        $data = $request->validated();

        $sparringService->requestJoin(
            $sparring,
            $request->user(),
            $data['team_name'],
            $data['message']
        );

        return back()->with('success', 'Permintaan bergabung sparring berhasil dikirim.');
    }

    public function respond(
        RespondSparringRequestRequest $request,
        SparringRequest $sparringRequest,
        SparringService $sparringService,
    ): RedirectResponse {
        $data = $request->validated();

        $sparringService->respondToRequest(
            $request->user(),
            $sparringRequest,
            $data['decision']
        );

        $message = $data['decision'] === SparringRequest::STATUS_ACCEPTED
            ? 'Lawan sparring berhasil diterima. Jadwal dicocokkan.'
            : 'Permintaan lawan ditolak.';

        return redirect()
            ->route('player.workspace', ['tab' => 'sparrings'])
            ->with('success', $message);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSparringRequestJoinRequest;
use App\Models\Sparring;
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
}

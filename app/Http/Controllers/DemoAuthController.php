<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DemoAuthController extends Controller
{
    /**
     * Pengalihan cepat akun demo untuk pengujian UAT lokal (hanya aktif di local/testing).
     */
    public function switchRole(Request $request): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([User::ROLE_PLAYER, User::ROLE_OWNER, User::ROLE_ADMIN])],
        ]);

        $email = match ($validated['role']) {
            User::ROLE_ADMIN => 'admin@arenabook.test',
            User::ROLE_OWNER => 'owner1@arenabook.test',
            default => 'player1@arenabook.test',
        };

        $user = User::where('email', $email)->where('is_active', true)->first()
            ?? User::where('role', $validated['role'])->where('is_active', true)->first();

        if (! $user) {
            return back()->with('error', 'Akun demo untuk peran tersebut tidak aktif atau belum di-seed.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $roleLabel = match ($user->role) {
            User::ROLE_OWNER => 'Pemilik Venue',
            User::ROLE_ADMIN => 'Admin',
            default => 'Pemain',
        };

        $target = match ($user->role) {
            User::ROLE_OWNER => app('router')->has('owner.dashboard') ? route('owner.dashboard') : route('home'),
            User::ROLE_ADMIN => app('router')->has('admin.dashboard') ? route('admin.dashboard') : route('home'),
            default => app('router')->has('player.workspace') ? route('player.workspace') : route('home'),
        };

        return redirect($target)->with('info', "Beralih ke akun {$user->name} ({$roleLabel}).");
    }
}

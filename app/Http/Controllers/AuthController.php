<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('auth/Login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->with('auth_tab', 'login');
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda dinonaktifkan oleh admin. Hubungi pengelola platform.'])
                ->with('auth_tab', 'login');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->redirectPathFor($user))
            ->with('success', "Selamat datang kembali, {$user->name}.");
    }

    public function showRegister(): Response
    {
        return Inertia::render('auth/Register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'password' => $data['password'],
        ]);

        // Role divalidasi di RegisterRequest hanya boleh 'player' atau 'owner'.
        $user->forceFill([
            'role' => $data['role'],
            'is_active' => true,
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        $roleLabel = $user->isOwner() ? 'Pemilik Venue' : 'Pemain';

        return redirect($this->redirectPathFor($user))
            ->with('success', "Registrasi berhasil sebagai {$roleLabel}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('info', 'Anda telah keluar dari sesi.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'Tautan reset kata sandi telah dikirim ke email Anda jika akun terdaftar.');
        }

        // Tetap beri pesan netral agar tidak membocorkan keberadaan email.
        return back()->with('status', 'Jika email terdaftar, tautan pemulihan kata sandi telah diproses.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    private function redirectPathFor(User $user): string
    {
        if ($user->isOwner() && app('router')->has('owner.dashboard')) {
            return route('owner.dashboard');
        }
        if ($user->isAdmin() && app('router')->has('admin.dashboard')) {
            return route('admin.dashboard');
        }
        if ($user->isPlayer() && app('router')->has('player.workspace')) {
            return route('player.workspace');
        }

        return route('home');
    }
}

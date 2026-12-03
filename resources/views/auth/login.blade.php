@extends('layouts.app')

@section('title', 'Masuk — ArenaBook')

@section('content')
    <div class="max-w-md mx-auto px-4 py-12">
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="px-6 py-4 border-b border-slate-200">
                <h1 class="text-lg font-bold text-slate-900">Masuk ke ArenaBook</h1>
                <p class="text-xs text-slate-500 mt-0.5">Akses pemesanan lapangan, Open Sparring, atau dasbor venue Anda.</p>
            </div>

            <div class="p-6 space-y-5">
                @if ($errors->any())
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                        @foreach ($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="login-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                        <input
                            id="login-email"
                            type="email"
                            name="email"
                            required
                            autofocus
                            value="{{ old('email') }}"
                            placeholder="player1@arenabook.test"
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="login-password" class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-medium text-emerald-700 hover:underline">Lupa sandi?</a>
                        </div>
                        <input
                            id="login-password"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-600" />
                        <span>Ingat sesi saya</span>
                    </label>
                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors cursor-pointer"
                    >
                        Masuk
                    </button>
                </form>

                <p class="text-xs text-center text-slate-600">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:underline">Daftar sekarang</a>
                </p>

                @if (app()->environment(['local', 'testing']) && Route::has('demo.switch'))
                    <div class="pt-4 border-t border-slate-200">
                        <p class="text-xs font-semibold text-slate-500 mb-2.5">Akses Cepat Akun Demo (3 Peran PRD)</p>
                        <div class="space-y-2">
                            @foreach ([
                                ['role' => 'player', 'label' => 'Pemain (Akun Demo 1)', 'email' => 'player1@arenabook.test'],
                                ['role' => 'owner', 'label' => 'Pemilik Venue (Akun Demo 1)', 'email' => 'owner1@arenabook.test'],
                                ['role' => 'admin', 'label' => 'Admin Platform', 'email' => 'admin@arenabook.test'],
                            ] as $acc)
                                <form method="POST" action="{{ route('demo.switch') }}">
                                    @csrf
                                    <input type="hidden" name="role" value="{{ $acc['role'] }}" />
                                    <button
                                        type="submit"
                                        class="w-full flex items-center justify-between px-3.5 py-2 text-left text-xs border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50/40 rounded-lg transition-colors cursor-pointer"
                                    >
                                        <span class="font-semibold text-slate-900">{{ $acc['label'] }}</span>
                                        <span class="font-mono text-slate-500">{{ $acc['email'] }}</span>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

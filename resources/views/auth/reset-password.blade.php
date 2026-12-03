@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi — ArenaBook')

@section('content')
    <div class="max-w-md mx-auto px-4 py-12">
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="px-6 py-4 border-b border-slate-200">
                <h1 class="text-lg font-bold text-slate-900">Buat Kata Sandi Baru</h1>
            </div>

            <div class="p-6 space-y-4">
                @if ($errors->any())
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                        @foreach ($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}" />
                    <div>
                        <label for="reset-email" class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input
                            id="reset-email"
                            type="email"
                            name="email"
                            required
                            value="{{ old('email', $email) }}"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label for="reset-password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                        <input
                            id="reset-password"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label for="reset-password-conf" class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                        <input
                            id="reset-password-conf"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors cursor-pointer"
                    >
                        Simpan Kata Sandi Baru
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

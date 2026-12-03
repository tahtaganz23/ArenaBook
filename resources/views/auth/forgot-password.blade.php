@extends('layouts.app')

@section('title', 'Lupa Kata Sandi — ArenaBook')

@section('content')
    <div class="max-w-md mx-auto px-4 py-12">
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="px-6 py-4 border-b border-slate-200">
                <h1 class="text-lg font-bold text-slate-900">Reset Kata Sandi</h1>
                <p class="text-xs text-slate-500 mt-0.5">Masukkan email akun terdaftar untuk menerima tautan pemulihan.</p>
            </div>

            <div class="p-6 space-y-4">
                @if (session('status'))
                    <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                        @foreach ($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="forgot-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                        <input
                            id="forgot-email"
                            type="email"
                            name="email"
                            required
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer"
                    >
                        Kirim Tautan Reset
                    </button>
                </form>

                <p class="text-xs text-center text-slate-600">
                    <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">Kembali ke halaman masuk</a>
                </p>
            </div>
        </div>
    </div>
@endsection

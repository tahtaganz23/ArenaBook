@extends('layouts.app')

@section('title', 'Daftar Akun — ArenaBook')

@section('content')
    <div class="max-w-md mx-auto px-4 py-12">
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="px-6 py-4 border-b border-slate-200">
                <h1 class="text-lg font-bold text-slate-900">Daftar Akun Baru</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pilih peran sebagai Pemain / Kapten Tim atau Pemilik Venue.</p>
            </div>

            <div class="p-6 space-y-5">
                @if ($errors->any())
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                        @foreach ($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <form
                    x-data="{ selectedRole: @js(old('role', 'player')) }"
                    method="POST"
                    action="{{ route('register.submit') }}"
                    class="space-y-4"
                >
                    @csrf
                    <input type="hidden" name="role" :value="selectedRole" />

                    <div>
                        <span class="block text-xs font-semibold text-slate-700 mb-1.5">Peran Akun</span>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="selectedRole = 'player'"
                                :class="selectedRole === 'player' ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
                                class="py-2 px-3 text-xs font-semibold rounded-lg border transition-colors cursor-pointer"
                            >
                                Pemain / Kapten Tim
                            </button>
                            <button
                                type="button"
                                @click="selectedRole = 'owner'"
                                :class="selectedRole === 'owner' ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
                                class="py-2 px-3 text-xs font-semibold rounded-lg border transition-colors cursor-pointer"
                            >
                                Pemilik Venue
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="reg-name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                        <input
                            id="reg-name"
                            type="text"
                            name="name"
                            required
                            value="{{ old('name') }}"
                            placeholder="Contoh: Andi Wijaya"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>

                    <div>
                        <label for="reg-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Unik</label>
                        <input
                            id="reg-email"
                            type="email"
                            name="email"
                            required
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>

                    <div>
                        <label for="reg-phone" class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP / WhatsApp</label>
                        <input
                            id="reg-phone"
                            type="tel"
                            name="phone"
                            value="{{ old('phone') }}"
                            placeholder="0812-xxxx-xxxx"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="reg-password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                            <input
                                id="reg-password"
                                type="password"
                                name="password"
                                required
                                minlength="8"
                                placeholder="Minimal 8 karakter"
                                class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                            />
                        </div>
                        <div>
                            <label for="reg-password-conf" class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Sandi</label>
                            <input
                                id="reg-password-conf"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="8"
                                placeholder="Ulangi kata sandi"
                                class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors cursor-pointer"
                    >
                        Buat Akun
                    </button>
                </form>

                <p class="text-xs text-center text-slate-600">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
@endsection

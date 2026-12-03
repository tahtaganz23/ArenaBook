@guest
    <div
        x-show="authModalOpen"
        x-cloak
        @keydown.escape.window="authModalOpen = false"
        class="fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto no-print"
        role="dialog"
        aria-modal="true"
        aria-labelledby="auth-modal-title"
    >
        <div @click.outside="authModalOpen = false" class="bg-white border border-slate-200 rounded-xl w-full max-w-md overflow-hidden shadow-xl my-auto">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <h2
                    id="auth-modal-title"
                    class="text-lg font-bold text-slate-900"
                    x-text="authTab === 'login' ? 'Masuk ke ArenaBook' : (authTab === 'register' ? 'Daftar Akun Baru' : 'Reset Kata Sandi')"
                ></h2>
                <button
                    type="button"
                    @click="authModalOpen = false"
                    aria-label="Tutup dialog"
                    class="p-1.5 text-slate-500 hover:text-slate-900 rounded-lg cursor-pointer"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-5">
                {{-- Segmented Tabs --}}
                <div class="grid grid-cols-3 gap-1 p-1 bg-slate-100 rounded-lg">
                    <button
                        type="button"
                        @click="authTab = 'login'"
                        :class="authTab === 'login' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="py-1.5 text-xs font-semibold rounded-md transition-colors cursor-pointer"
                    >
                        Masuk
                    </button>
                    <button
                        type="button"
                        @click="authTab = 'register'"
                        :class="authTab === 'register' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="py-1.5 text-xs font-semibold rounded-md transition-colors cursor-pointer"
                    >
                        Daftar
                    </button>
                    <button
                        type="button"
                        @click="authTab = 'forgot'"
                        :class="authTab === 'forgot' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="py-1.5 text-xs font-semibold rounded-md transition-colors cursor-pointer"
                    >
                        Lupa Sandi
                    </button>
                </div>

                @if ($errors->any())
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                        @foreach ($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                {{-- Login Form --}}
                <form x-show="authTab === 'login'" method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="modal-login-email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Email
                        </label>
                        <input
                            id="modal-login-email"
                            type="email"
                            name="email"
                            required
                            value="{{ old('email') }}"
                            placeholder="player1@arenabook.test"
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label for="modal-login-password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Kata Sandi
                        </label>
                        <input
                            id="modal-login-password"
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

                {{-- Register Form --}}
                <form
                    x-show="authTab === 'register'"
                    x-cloak
                    x-data="{ selectedRole: @js(old('role', 'player')) }"
                    method="POST"
                    action="{{ route('register.submit') }}"
                    class="space-y-3.5"
                >
                    @csrf
                    <input type="hidden" name="role" :value="selectedRole" />
                    <div>
                        <span class="block text-xs font-semibold text-slate-700 mb-1">
                            Peran Akun
                        </span>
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
                        <label for="modal-reg-name" class="block text-xs font-semibold text-slate-700 mb-1">
                            Nama Lengkap
                        </label>
                        <input
                            id="modal-reg-name"
                            type="text"
                            name="name"
                            required
                            value="{{ old('name') }}"
                            placeholder="Contoh: Andi Wijaya"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label for="modal-reg-email" class="block text-xs font-semibold text-slate-700 mb-1">
                            Email Unik
                        </label>
                        <input
                            id="modal-reg-email"
                            type="email"
                            name="email"
                            required
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label for="modal-reg-phone" class="block text-xs font-semibold text-slate-700 mb-1">
                            Nomor HP / WhatsApp
                        </label>
                        <input
                            id="modal-reg-phone"
                            type="tel"
                            name="phone"
                            value="{{ old('phone') }}"
                            placeholder="0812-xxxx-xxxx"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="modal-reg-pass" class="block text-xs font-semibold text-slate-700 mb-1">
                                Kata Sandi
                            </label>
                            <input
                                id="modal-reg-pass"
                                type="password"
                                name="password"
                                required
                                minlength="8"
                                placeholder="Min. 8 karakter"
                                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                            />
                        </div>
                        <div>
                            <label for="modal-reg-pass-conf" class="block text-xs font-semibold text-slate-700 mb-1">
                                Ulangi Sandi
                            </label>
                            <input
                                id="modal-reg-pass-conf"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="8"
                                placeholder="Ulangi sandi"
                                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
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

                {{-- Forgot Password Form --}}
                <form x-show="authTab === 'forgot'" x-cloak method="POST" action="{{ route('password.email') }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Masukkan email akun terdaftar untuk menerima tautan pemulihan kata sandi.
                    </p>
                    <input
                        type="email"
                        name="email"
                        required
                        value="{{ old('email') }}"
                        placeholder="nama@email.com"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                    />
                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer"
                    >
                        Kirim Tautan Reset
                    </button>
                </form>

                {{-- 1-Click Demo Switcher (Local/Testing UAT Only) --}}
                @if (app()->environment(['local', 'testing']) && Route::has('demo.switch'))
                    <div class="pt-4 border-t border-slate-200">
                        <p class="text-xs font-semibold text-slate-500 mb-2.5">
                            Akses Cepat Akun Demo (3 Peran PRD)
                        </p>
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
@endguest

@auth
    @php
        $user = auth()->user();
        $roleLabels = [
            'player' => 'Pemain',
            'owner' => 'Pemilik Venue',
            'admin' => 'Admin Platform',
        ];
        $workspaceUrl = $user->isOwner()
            ? (Route::has('owner.dashboard') ? route('owner.dashboard') : route('home'))
            : ($user->isAdmin()
                ? (Route::has('admin.dashboard') ? route('admin.dashboard') : route('home'))
                : (Route::has('player.workspace') ? route('player.workspace') : route('home')));
        $workspaceLabel = $user->isOwner()
            ? 'Buka Dasbor Pemilik Venue'
            : ($user->isAdmin() ? 'Buka Panel Admin' : 'Buka Pemesanan & Sparring Saya');
        $favoriteSportId = optional($navUserSportLevels->firstWhere('is_favorite', true))->sport_id
            ?? optional($navSports->first())->id;
    @endphp

    <div
        x-show="accountDrawerOpen"
        x-cloak
        @keydown.escape.window="accountDrawerOpen = false"
        class="fixed inset-0 z-50 bg-slate-950/40 flex justify-end no-print"
        role="dialog"
        aria-modal="true"
        aria-label="Panel Akun dan Notifikasi"
    >
        <div
            @click.outside="accountDrawerOpen = false"
            class="bg-white w-full max-w-md h-full border-l border-slate-200 flex flex-col shadow-xl"
        >
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</p>
                    <p class="text-xs text-slate-500 truncate">
                        {{ $roleLabels[$user->role] ?? ucfirst($user->role) }} &middot; {{ $user->email }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="accountDrawerOpen = false"
                    aria-label="Tutup panel akun"
                    class="p-2 text-slate-500 hover:text-slate-900 rounded-lg cursor-pointer"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            {{-- Workspace Quick Nav + UAT Role Switcher --}}
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 space-y-3">
                @if (app()->environment(['local', 'testing']) && Route::has('demo.switch'))
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-600">
                            Simulasi Peran (UAT)
                        </span>
                        <div class="flex items-center gap-1 p-0.5 bg-white border border-slate-200 rounded-lg">
                            @foreach (['player' => 'Pemain', 'owner' => 'Pemilik', 'admin' => 'Admin'] as $rKey => $rLabel)
                                <form method="POST" action="{{ route('demo.switch') }}">
                                    @csrf
                                    <input type="hidden" name="role" value="{{ $rKey }}" />
                                    <button
                                        type="submit"
                                        class="px-2.5 py-1 text-xs font-medium rounded-md transition-colors cursor-pointer whitespace-nowrap {{ $user->role === $rKey ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}"
                                    >
                                        {{ $rLabel }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif

                <a
                    href="{{ $workspaceUrl }}"
                    class="block text-center w-full py-2 px-4 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors"
                >
                    {{ $workspaceLabel }}
                </a>
            </div>

            {{-- Segmented Tabs --}}
            <div class="px-6 pt-4">
                <div class="grid grid-cols-2 gap-1 p-1 bg-slate-100 rounded-lg">
                    <button
                        type="button"
                        @click="drawerTab = 'notifications'"
                        :class="drawerTab === 'notifications' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="flex items-center justify-center gap-1.5 py-2 text-xs font-semibold rounded-md transition-colors cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                        </svg>
                        <span>Notifikasi ({{ $navUnreadCount }})</span>
                    </button>
                    <button
                        type="button"
                        @click="drawerTab = 'profile'"
                        :class="drawerTab === 'profile' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="flex items-center justify-center gap-1.5 py-2 text-xs font-semibold rounded-md transition-colors cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                        <span>Edit Profil</span>
                    </button>
                </div>
            </div>

            {{-- Body --}}
            <div class="flex-1 overflow-y-auto p-6">
                {{-- Notifications Tab --}}
                <div x-show="drawerTab === 'notifications'" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">
                            Pemberitahuan Terbaru
                        </h3>
                        @if ($navUnreadCount > 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-emerald-700 hover:underline cursor-pointer">
                                    Tandai semua dibaca
                                </button>
                            </form>
                        @endif
                    </div>

                    @if ($navNotifications->isEmpty())
                        <p class="text-sm text-slate-500 py-8 text-center border border-dashed border-slate-200 rounded-lg">
                            Belum ada notifikasi baru.
                        </p>
                    @else
                        <div class="divide-y divide-slate-200 border border-slate-200 rounded-lg overflow-hidden">
                            @foreach ($navNotifications as $notif)
                                @php
                                    $isUnread = is_null($notif->read_at);
                                    $data = $notif->data ?? [];
                                @endphp
                                <div class="p-4 space-y-1.5 {{ $isUnread ? 'bg-emerald-50/40' : 'bg-white' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-semibold text-slate-900">
                                            {{ $data['title'] ?? 'Notifikasi ArenaBook' }}
                                        </p>
                                        @if ($isUnread)
                                            <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                                                @csrf
                                                <button type="submit" class="text-xs text-emerald-700 hover:text-emerald-900 flex items-center gap-1 shrink-0 cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M20 6 9 17l-5-5" />
                                                    </svg>
                                                    <span>Dibaca</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        {{ $data['message'] ?? '' }}
                                    </p>
                                    <p class="text-[11px] font-mono text-slate-400">
                                        {{ $notif->created_at?->translatedFormat('d M H:i') }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Profile Edit Tab --}}
                <form x-show="drawerTab === 'profile'" x-cloak method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @if ($errors->any())
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                            @foreach ($errors->all() as $err)
                                <p>{{ $err }}</p>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <label for="drawer-profile-name" class="block text-xs font-semibold text-slate-700 mb-1">
                            Nama Lengkap
                        </label>
                        <input
                            id="drawer-profile-name"
                            type="text"
                            name="name"
                            required
                            value="{{ old('name', $user->name) }}"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label for="drawer-profile-phone" class="block text-xs font-semibold text-slate-700 mb-1">
                            Nomor HP
                        </label>
                        <input
                            id="drawer-profile-phone"
                            type="text"
                            name="phone"
                            value="{{ old('phone', $user->phone) }}"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>

                    @if ($user->isPlayer() && $navSports->isNotEmpty())
                        <div>
                            <label for="drawer-fav-sport" class="block text-xs font-semibold text-slate-700 mb-1">
                                Olahraga Favorit (untuk Rekomendasi Sparring)
                            </label>
                            <select
                                id="drawer-fav-sport"
                                name="favorite_sport_id"
                                class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-emerald-600"
                            >
                                @foreach ($navSports as $sport)
                                    <option value="{{ $sport->id }}" @selected((int) old('favorite_sport_id', $favoriteSportId) === $sport->id)>
                                        {{ $sport->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-2.5 pt-2">
                            <p class="text-xs font-semibold text-slate-700">
                                Level Permainan per Olahraga
                            </p>
                            @foreach ($navSports as $sport)
                                @php
                                    $currentLevel = optional($navUserSportLevels->get($sport->id))->level ?? 'pemula';
                                @endphp
                                <div class="flex items-center justify-between gap-3 py-1.5 border-b border-slate-100">
                                    <span class="text-xs font-medium text-slate-700">
                                        {{ $sport->name }}
                                    </span>
                                    <select
                                        name="skill_levels[{{ $sport->id }}]"
                                        aria-label="Level {{ $sport->name }}"
                                        class="px-2.5 py-1.5 text-xs border border-slate-300 rounded-md bg-white"
                                    >
                                        @foreach (['pemula' => 'Pemula', 'menengah' => 'Menengah', 'mahir' => 'Mahir'] as $lvlKey => $lvlLabel)
                                            <option value="{{ $lvlKey }}" @selected(old("skill_levels.{$sport->id}", $currentLevel) === $lvlKey)>
                                                {{ $lvlLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors cursor-pointer"
                    >
                        Simpan Perubahan
                    </button>
                </form>
            </div>

            {{-- Logout Footer --}}
            <div class="px-6 py-4 border-t border-slate-200">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-2 py-2 px-4 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" x2="9" y1="12" y2="12" />
                        </svg>
                        <span>Keluar dari Sesi</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endauth

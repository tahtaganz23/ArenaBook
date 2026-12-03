@php
    $user = auth()->user();
    $unreadCount = $navUnreadCount ?? 0;

    $navItems = [
        [
            'label' => 'Beranda',
            'href' => route('home'),
            'active' => request()->routeIs('home'),
        ],
        [
            'label' => 'Cari Venue',
            'href' => Route::has('venues.index') ? route('venues.index') : '#',
            'active' => request()->routeIs('venues.*'),
        ],
        [
            'label' => 'Open Sparring',
            'href' => Route::has('sparrings.index') ? route('sparrings.index') : '#',
            'active' => request()->routeIs('sparrings.*'),
        ],
    ];

    if ($user) {
        if ($user->isOwner()) {
            $navItems[] = [
                'label' => 'Dasbor Pemilik',
                'href' => Route::has('owner.dashboard') ? route('owner.dashboard') : '#',
                'active' => request()->routeIs('owner.*'),
            ];
        } elseif ($user->isAdmin()) {
            $navItems[] = [
                'label' => 'Panel Admin',
                'href' => Route::has('admin.dashboard') ? route('admin.dashboard') : '#',
                'active' => request()->routeIs('admin.*'),
            ];
        } else {
            $navItems[] = [
                'label' => 'Pemesanan Saya',
                'href' => Route::has('player.workspace') ? route('player.workspace') : '#',
                'active' => request()->routeIs('player.*'),
            ];
        }
    }
@endphp

<header class="sticky top-0 z-30 bg-white/95 backdrop-blur-sm border-b border-slate-200 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-8">
        {{-- Zone 1: Single-line Brand wordmark --}}
        <a
            href="{{ route('home') }}"
            class="font-display text-2xl font-bold tracking-tight text-slate-900 whitespace-nowrap shrink-0 rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
        >
            ArenaBook
        </a>

        {{-- Zone 2: Concise single-line text nav links --}}
        <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-7 text-sm font-medium">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['href'] }}"
                    class="whitespace-nowrap shrink-0 py-1 border-b-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 {{ $item['active'] ? 'border-emerald-600 text-slate-900 font-semibold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Zone 3: Single Primary Action --}}
        <div class="flex items-center gap-3 shrink-0">
            @auth
                <button
                    type="button"
                    @click="accountDrawerOpen = true"
                    class="px-4 py-2 text-sm font-medium text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                >
                    {{ \Illuminate\Support\Str::before($user->name, ' ') }}
                    @if ($unreadCount > 0)
                        <span class="font-mono tabular-nums">({{ $unreadCount }})</span>
                    @endif
                </button>
            @else
                <button
                    type="button"
                    @click="authModalOpen = true; authTab = 'login'"
                    class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                >
                    Masuk / Daftar
                </button>
            @endauth

            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-label="mobileMenuOpen ? 'Tutup menu' : 'Buka menu'"
                class="md:hidden p-2 text-slate-700 hover:text-slate-900 rounded-lg border border-slate-200 cursor-pointer"
            >
                <svg x-show="!mobileMenuOpen" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="4" x2="20" y1="12" y2="12" />
                    <line x1="4" x2="20" y1="6" y2="6" />
                    <line x1="4" x2="20" y1="18" y2="18" />
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile Menu --}}
    <div x-show="mobileMenuOpen" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1">
        @foreach ($navItems as $item)
            <a
                href="{{ $item['href'] }}"
                class="block w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium {{ $item['active'] ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}"
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</header>

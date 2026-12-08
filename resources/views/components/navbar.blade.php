@php
    $user = auth()->user();
    $unreadCount = $navUnreadCount ?? 0;
    $isCinematicHome = request()->routeIs('home');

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

<header @class([
    'sticky top-0 z-30 border-b no-print',
    'bg-black text-white border-white/15' => $isCinematicHome,
    'bg-white/95 backdrop-blur-sm border-slate-200' => ! $isCinematicHome,
])>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-8">
        {{-- Zone 1: Single-line Brand wordmark --}}
        <a
            href="{{ route('home') }}"
            class="font-display text-2xl font-bold tracking-tight {{ $isCinematicHome ? 'text-white focus-visible:ring-white' : 'text-slate-900 focus-visible:ring-emerald-600' }} whitespace-nowrap shrink-0 rounded focus-visible:outline-none focus-visible:ring-2"
        >
            ArenaBook
        </a>

        {{-- Zone 2: Concise single-line text nav links --}}
        <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-7 text-sm font-medium">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['href'] }}"
                    class="whitespace-nowrap shrink-0 py-1 border-b-2 transition-colors focus-visible:outline-none focus-visible:ring-2 {{ $isCinematicHome ? 'focus-visible:ring-white' : 'focus-visible:ring-emerald-600' }} {{ $item['active'] ? ($isCinematicHome ? 'border-white text-white font-semibold' : 'border-emerald-600 text-slate-900 font-semibold') : ($isCinematicHome ? 'border-transparent text-white/70 hover:text-white hover:border-white/40' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300') }}"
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
                    class="px-4 py-2 text-sm font-medium {{ $isCinematicHome ? 'text-white border border-white hover:bg-white hover:text-black focus-visible:ring-white' : 'text-white bg-slate-900 hover:bg-slate-800 focus-visible:ring-emerald-600' }} {{ $isCinematicHome ? 'rounded-full' : 'rounded-lg' }} transition-colors whitespace-nowrap shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2"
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
                    class="px-4 py-2 text-sm font-medium {{ $isCinematicHome ? 'text-white border border-white hover:bg-white hover:text-black focus-visible:ring-white' : 'text-white bg-emerald-600 hover:bg-emerald-700 focus-visible:ring-emerald-600' }} {{ $isCinematicHome ? 'rounded-full' : 'rounded-lg' }} transition-colors whitespace-nowrap shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2"
                >
                    Masuk / Daftar
                </button>
            @endauth

            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-label="mobileMenuOpen ? 'Tutup menu' : 'Buka menu'"
                :aria-expanded="mobileMenuOpen.toString()"
                class="md:hidden p-2 {{ $isCinematicHome ? 'text-white hover:text-white border-white/30' : 'text-slate-700 hover:text-slate-900 border-slate-200' }} rounded-lg border cursor-pointer"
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
    <div x-show="mobileMenuOpen" x-cloak @class([
        'md:hidden border-t px-4 py-3 space-y-1',
        'border-white/15 bg-black' => $isCinematicHome,
        'border-slate-200 bg-white' => ! $isCinematicHome,
    ])>
        @foreach ($navItems as $item)
            <a
                href="{{ $item['href'] }}"
                class="block w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium {{ $isCinematicHome ? ($item['active'] ? 'bg-white/10 text-white font-semibold' : 'text-white/75 hover:bg-white/10 hover:text-white') : ($item['active'] ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-700 hover:bg-slate-50') }}"
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</header>

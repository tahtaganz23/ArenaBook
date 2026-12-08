<footer @class([
    'border-t no-print',
    'bg-black border-white/15 mt-0 text-white' => request()->routeIs('home'),
    'bg-white border-slate-200 mt-16' => ! request()->routeIs('home'),
])>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="space-y-1">
            <p class="font-display text-xl font-bold {{ request()->routeIs('home') ? 'text-white' : 'text-slate-900' }}">
                ArenaBook
            </p>
            <p class="text-xs {{ request()->routeIs('home') ? 'text-white/55' : 'text-slate-500' }}">
                Sistem Reservasi Lapangan Olahraga &amp; Jadwal Open Sparring
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-6 text-xs font-medium {{ request()->routeIs('home') ? 'text-white/70' : 'text-slate-600' }}">
            <a href="{{ Route::has('venues.index') ? route('venues.index') : '#' }}" class="{{ request()->routeIs('home') ? 'hover:text-white' : 'hover:text-slate-900' }}">
                Daftar Venue
            </a>
            <a href="{{ Route::has('sparrings.index') ? route('sparrings.index') : '#' }}" class="{{ request()->routeIs('home') ? 'hover:text-white' : 'hover:text-slate-900' }}">
                Open Sparring
            </a>

            @if (app()->environment(['local', 'testing']) && Route::has('demo.switch'))
                <span class="{{ request()->routeIs('home') ? 'text-white/25' : 'text-slate-300' }}" aria-hidden="true">|</span>
                <form method="POST" action="{{ route('demo.switch') }}" class="inline">
                    @csrf
                    <input type="hidden" name="role" value="player" />
                    <button type="submit" class="{{ request()->routeIs('home') ? 'hover:text-white' : 'hover:text-emerald-700' }} cursor-pointer">
                        Demo Pemain
                    </button>
                </form>
                <form method="POST" action="{{ route('demo.switch') }}" class="inline">
                    @csrf
                    <input type="hidden" name="role" value="owner" />
                    <button type="submit" class="{{ request()->routeIs('home') ? 'hover:text-white' : 'hover:text-emerald-700' }} cursor-pointer">
                        Demo Pemilik Venue
                    </button>
                </form>
                <form method="POST" action="{{ route('demo.switch') }}" class="inline">
                    @csrf
                    <input type="hidden" name="role" value="admin" />
                    <button type="submit" class="{{ request()->routeIs('home') ? 'hover:text-white' : 'hover:text-emerald-700' }} cursor-pointer">
                        Demo Admin
                    </button>
                </form>
            @endif
        </div>
    </div>
</footer>

@extends('layouts.app')

@section('title', 'ArenaBook — Reservasi Lapangan Olahraga & Jadwal Sparring')

@section('content')
    <div class="space-y-16 pb-20">
        {{-- Hero Section --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
            <div class="relative rounded-2xl overflow-hidden border border-slate-200 bg-slate-900">
                <div class="aspect-[16/9] max-h-[520px] w-full relative">
                    <x-venue-image
                        :src="asset('images/venues/hero_arenabook_complex_1796267731290.jpg')"
                        alt="Kompleks lapangan mini soccer dan futsal ArenaBook pada senja hari"
                        title="ArenaBook Sports Complex"
                        class="w-full h-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/50 to-slate-950/20"></div>
                    <div class="absolute inset-0 flex flex-col justify-end p-6 sm:p-10 lg:p-12">
                        <div class="max-w-2xl space-y-4">
                            <p class="text-xs sm:text-sm font-medium text-emerald-300 tracking-wide">
                                Futsal &middot; Badminton &middot; Mini Soccer &middot; Open Sparring
                            </p>
                            <h1
                                class="font-display text-4xl sm:text-5xl lg:text-6xl font-bold text-white leading-[1.05] tracking-tight"
                                style="text-wrap: balance"
                            >
                                Pesan Lapangan Tanpa Bentrok, Temukan Lawan Sparring Sepadan.
                            </h1>
                            <p class="text-sm sm:text-base text-slate-200 max-w-xl leading-relaxed">
                                Pantau ketersediaan slot jam secara real-time, kunci jadwal dengan pembayaran terverifikasi, lalu buka tantangan sparring satu lawan satu tim.
                            </p>
                            <div class="pt-2 flex flex-wrap items-center gap-3">
                                <a
                                    href="{{ route('venues.index') }}"
                                    class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-500 rounded-lg transition-colors whitespace-nowrap shrink-0"
                                >
                                    <span>Cari Lapangan Sekarang</span>
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12h14" />
                                        <path d="m12 5 7 7-7 7" />
                                    </svg>
                                </a>
                                <a
                                    href="{{ route('sparrings.index') }}"
                                    class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/25 rounded-lg transition-colors whitespace-nowrap shrink-0"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="14.5 17.5 3 6 3 3 6 3 17.5 14.5" />
                                        <line x1="13" x2="19" y1="19" y2="13" />
                                        <line x1="16" x2="20" y1="16" y2="20" />
                                        <line x1="19" x2="21" y1="21" y2="19" />
                                        <polyline points="14.5 6.5 18 3 21 3 21 6 17.5 9.5" />
                                        <line x1="5" x2="9" y1="14" y2="18" />
                                        <line x1="7" x2="4" y1="17" y2="20" />
                                        <line x1="3" x2="5" y1="19" y2="21" />
                                    </svg>
                                    <span>Lihat Jadwal Sparring</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4-column Quick Availability Search Bar --}}
            <form
                method="GET"
                action="{{ route('venues.index') }}"
                class="mt-6 bg-white border border-slate-200 rounded-xl p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end"
            >
                <div>
                    <label for="home-sport" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Cabang Olahraga
                    </label>
                    <select
                        id="home-sport"
                        name="sport"
                        class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-emerald-600"
                    >
                        <option value="all">Semua Olahraga</option>
                        @foreach ($sports as $sp)
                            <option value="{{ $sp->slug }}">{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="home-city" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Kota
                    </label>
                    <select
                        id="home-city"
                        name="city"
                        class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-emerald-600"
                    >
                        <option value="all">Semua Kota</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="home-date" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Tanggal Main
                    </label>
                    <input
                        id="home-date"
                        type="date"
                        name="date"
                        value="{{ now()->addDay()->toDateString() }}"
                        min="{{ now()->toDateString() }}"
                        class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-emerald-600 font-mono"
                    />
                </div>
                <div>
                    <label for="home-q" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nama Venue
                    </label>
                    <div class="relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input
                            id="home-q"
                            type="text"
                            name="q"
                            placeholder="Cari nama venue..."
                            class="w-full pl-9 pr-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                </div>
                <button
                    type="submit"
                    class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors whitespace-nowrap cursor-pointer"
                >
                    Temukan Slot
                </button>
            </form>
        </section>

        {{-- Featured Venues --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <h2 class="font-display text-3xl font-bold text-slate-900 tracking-tight">
                        Venue Olahraga Pilihan
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">
                        Informasi harga reguler, tarif jam sibuk, dan ketersediaan slot transparan tanpa perlu chat manual.
                    </p>
                </div>
                <a
                    href="{{ route('venues.index') }}"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:text-emerald-800 whitespace-nowrap shrink-0"
                >
                    <span>Lihat Semua Venue ({{ $approvedVenuesCount }})</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($featuredVenues as $venue)
                    @php
                        $minPrice = $venue->courts->min('price_per_hour') ?? 0;
                        $sportNames = $venue->courts->pluck('sport.name')->filter()->unique()->values();
                        $avgRating = $venue->reviews_count > 0 ? number_format((float) $venue->reviews_avg_rating, 1) : 'Baru';
                    @endphp
                    <article class="bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col hover:border-slate-300 transition-colors">
                        <div class="aspect-[4/3] w-full bg-slate-100 overflow-hidden">
                            <x-venue-image
                                :src="$venue->photo_url"
                                :alt="$venue->name"
                                :title="$venue->name"
                            />
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                            <div class="space-y-1.5">
                                <p class="text-xs text-slate-500 truncate">
                                    {{ $venue->city }} &middot; {{ $sportNames->implode(', ') ?: 'Multi-sport' }}
                                </p>
                                <h3 class="text-base font-bold text-slate-900 leading-snug">
                                    {{ $venue->name }}
                                </h3>
                                <p class="text-xs text-slate-600 line-clamp-2">
                                    {{ $venue->address }}
                                </p>
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px] text-slate-500">Mulai dari</p>
                                    <p class="text-sm font-bold font-mono tabular-nums text-slate-900">
                                        Rp {{ number_format($minPrice, 0, ',', '.') }}/jam
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-medium text-slate-700 font-mono tabular-nums">
                                        ★ {{ $avgRating }}
                                        <span class="text-slate-400">({{ $venue->reviews_count }})</span>
                                    </p>
                                    <a
                                        href="{{ route('venues.show', $venue) }}"
                                        class="mt-1 inline-block text-xs font-semibold text-emerald-700 hover:text-emerald-800"
                                    >
                                        Lihat Jadwal →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Open Sparring Section --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <h2 class="font-display text-3xl font-bold text-slate-900 tracking-tight">
                        Tantangan Open Sparring Aktif
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">
                        Lapangan sudah terkonfirmasi oleh pembuat jadwal. Ajukan tim Anda sesuai level permainan.
                    </p>
                </div>
                <a
                    href="{{ route('sparrings.index') }}"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:text-emerald-800 whitespace-nowrap shrink-0"
                >
                    <span>Semua Jadwal Sparring</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                    </svg>
                </a>
            </div>

            @if ($openSparrings->isEmpty())
                <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-600">
                    Belum ada tantangan Open Sparring yang aktif saat ini.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($openSparrings as $spr)
                        @php
                            $booking = $spr->booking;
                            $venue = $booking?->court?->venue;
                            $teamTitle = $spr->team_name ?: ('Tim ' . ($spr->creator?->name ?? 'ArenaBook'));
                        @endphp
                        <div class="bg-white border border-slate-200 rounded-xl p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <p class="text-xs font-medium text-emerald-700">
                                    {{ $spr->sport?->name }} &middot; Level {{ ucfirst($spr->level) }} &middot; {{ $spr->players_needed }} Pemain/Tim
                                </p>
                                <h3 class="text-lg font-bold text-slate-900">
                                    {{ $teamTitle }}
                                </h3>
                                <p class="text-xs text-slate-600 line-clamp-2">
                                    {{ $spr->note ?: 'Siap bertanding secara sportif.' }}
                                </p>
                            </div>

                            <div class="pt-3 border-t border-slate-100 space-y-2 text-xs">
                                <div class="flex items-center gap-2 text-slate-700">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                                        <line x1="16" x2="16" y1="2" y2="6" />
                                        <line x1="8" x2="8" y1="2" y2="6" />
                                        <line x1="3" x2="21" y1="10" y2="10" />
                                    </svg>
                                    <span class="font-mono tabular-nums">
                                        @if ($booking)
                                            {{ $booking->date->locale('id')->translatedFormat('D, j M Y') }} &middot;
                                            {{ substr($booking->start_time, 0, 5) }} – {{ substr($booking->end_time, 0, 5) }}
                                        @else
                                            -
                                        @endif
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-slate-600 gap-2">
                                    <span class="truncate">
                                        {{ $venue?->name }} ({{ $venue?->city }})
                                    </span>
                                    <span class="font-mono font-semibold text-slate-900 shrink-0">
                                        {{ $spr->cost_share ? 'Rp ' . number_format($spr->cost_share, 0, ',', '.') : 'Gratis' }}
                                    </span>
                                </div>
                                <a
                                    href="{{ route('sparrings.index') }}"
                                    class="block text-center w-full mt-2 py-2 px-3 text-xs font-semibold text-slate-900 bg-slate-100 hover:bg-emerald-600 hover:text-white rounded-lg transition-colors"
                                >
                                    Ajukan Sebagai Lawan
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Editorial 3-Step Workflow (PRD §8) --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10">
                <div class="max-w-xl mb-8">
                    <h2 class="font-display text-3xl font-bold text-slate-900 tracking-tight">
                        Alur Pemesanan &amp; Open Sparring
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">
                        Dirancang agar pemain memesan slot dalam 5 langkah cepat tanpa risiko double-booking.
                    </p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="space-y-2">
                        <h3 class="text-base font-bold text-slate-900">
                            01. Pilih Slot Jam Real-Time
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Filter berdasarkan cabang olahraga, kota, dan tanggal. Sistem memeriksa bentrok jadwal serta tarif jam sibuk secara otomatis sebelum mengunci slot.
                        </p>
                    </div>
                    <div class="space-y-2">
                        <h3 class="text-base font-bold text-slate-900">
                            02. Unggah Bukti &amp; Verifikasi
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Unggah bukti transfer dalam batas waktu 60 menit. Pemilik venue memverifikasi pembayaran sehingga status pemesanan berubah menjadi Terkonfirmasi.
                        </p>
                    </div>
                    <div class="space-y-2">
                        <h3 class="text-base font-bold text-slate-900">
                            03. Buka atau Ikuti Sparring
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Pemesanan terkonfirmasi dapat langsung dipublikasikan ke daftar Open Sparring. Terima satu tim lawan yang sesuai level permainan Anda.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

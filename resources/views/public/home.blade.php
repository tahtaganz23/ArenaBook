@extends('layouts.app')

@section('title', 'ArenaBook — Reservasi Lapangan Olahraga & Jadwal Sparring')

@section('content')
    <div class="home-cinematic pb-20">
        <section class="pt-8 sm:pt-14 lg:pt-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-5xl">
                    <h1 class="home-display text-4xl sm:text-6xl lg:text-7xl leading-[1.02] tracking-tight">
                        Pesan Lapangan Tanpa Bentrok, Temukan Lawan Sparring Sepadan.
                    </h1>
                    <p class="mt-4 sm:mt-6 max-w-3xl text-base sm:text-lg leading-relaxed text-white/75">
                        Pantau ketersediaan slot jam secara real-time, kunci jadwal dengan pembayaran terverifikasi, lalu buka tantangan sparring satu lawan satu tim.
                    </p>
                </div>

                <form
                    method="GET"
                    action="{{ route('venues.index') }}"
                    class="home-search mt-6 sm:mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1.2fr_auto] gap-3 items-end rounded-xl border border-white/15 bg-[#0a0a0a] p-4 sm:p-5 text-white"
                >
                    <div>
                        <label for="home-sport" class="block text-xs font-medium text-white/65 mb-2">
                            Cabang Olahraga
                        </label>
                        <select
                            id="home-sport"
                            name="sport"
                            class="w-full min-h-11 px-3 py-2.5 text-sm border border-white/30 rounded-lg bg-black text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <option value="all">Semua Olahraga</option>
                            @foreach ($sports as $sp)
                                <option value="{{ $sp->slug }}">{{ $sp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="home-city" class="block text-xs font-medium text-white/65 mb-2">
                            Kota
                        </label>
                        <select
                            id="home-city"
                            name="city"
                            class="w-full min-h-11 px-3 py-2.5 text-sm border border-white/30 rounded-lg bg-black text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <option value="all">Semua Kota</option>
                            @foreach ($cities as $c)
                                <option value="{{ $c }}">{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="home-date" class="block text-xs font-medium text-white/65 mb-2">
                            Tanggal Main
                        </label>
                        <input
                            id="home-date"
                            type="date"
                            name="date"
                            value="{{ now()->addDay()->toDateString() }}"
                            min="{{ now()->toDateString() }}"
                            class="w-full min-h-11 px-3 py-2.5 text-sm border border-white/30 rounded-lg bg-black text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        />
                    </div>
                    <div>
                        <label for="home-q" class="block text-xs font-medium text-white/65 mb-2">
                            Nama Venue
                        </label>
                        <input
                            id="home-q"
                            type="text"
                            name="q"
                            placeholder="Cari nama venue..."
                            class="w-full min-h-11 px-3 py-2.5 text-sm border border-white/30 rounded-lg bg-black text-white placeholder:text-white/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        />
                    </div>
                    <button
                        type="submit"
                        class="w-full min-h-11 px-6 py-3 text-sm font-medium text-white border-2 border-white bg-transparent hover:bg-white hover:text-black rounded-full transition-colors whitespace-nowrap cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#0a0a0a]"
                    >
                        Temukan Slot
                    </button>
                </form>
                <p class="mt-4 text-sm text-white/55">
                    Futsal &middot; Badminton &middot; Mini Soccer &middot; Open Sparring
                </p>
                <div class="mt-4 flex justify-end">
                    <a
                        href="{{ route('sparrings.index') }}"
                        class="inline-flex items-center gap-2 text-sm text-white/75 underline underline-offset-4 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        Lihat Jadwal Sparring
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </a>
                </div>
            </div>

            <div class="mt-12 sm:mt-16 h-[34vh] min-h-[220px] max-h-[560px] sm:h-[42vw]">
                <x-venue-image
                    :src="asset('images/venues/hero_arenabook_complex_1796267731290.jpg')"
                    alt="Kompleks lapangan mini soccer dan futsal ArenaBook pada senja hari"
                    title="ArenaBook Sports Complex"
                    class="w-full h-full object-cover"
                />
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 sm:pt-24">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-5 border-b border-white/15 pb-6">
                <div>
                    <h2 class="home-display text-4xl sm:text-5xl leading-tight">
                        Venue Olahraga Pilihan
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm sm:text-base leading-relaxed text-white/65">
                        Informasi harga reguler, tarif jam sibuk, dan ketersediaan slot transparan tanpa perlu chat manual.
                    </p>
                </div>
                <a
                    href="{{ route('venues.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-medium text-white underline underline-offset-4 hover:text-white/70 whitespace-nowrap shrink-0"
                >
                    <span>Lihat Semua Venue ({{ $approvedVenuesCount }})</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-10 pt-7">
                @foreach ($featuredVenues as $venue)
                    @php
                        $minPrice = $venue->courts->min('price_per_hour') ?? 0;
                        $sportNames = $venue->courts->pluck('sport.name')->filter()->unique()->values();
                        $avgRating = $venue->reviews_count > 0 ? number_format((float) $venue->reviews_avg_rating, 1) : 'Baru';
                    @endphp
                    <article class="min-w-0">
                        <div class="aspect-[4/3] w-full overflow-hidden">
                            <x-venue-image
                                :src="$venue->photo_url"
                                :alt="$venue->name"
                                :title="$venue->name"
                            />
                        </div>
                        <div class="pt-4">
                            <p class="text-xs text-white/55 truncate">
                                {{ $venue->city }} &middot; {{ $sportNames->implode(', ') ?: 'Multi-sport' }}
                            </p>
                            <h3 class="mt-2 text-base font-medium text-white leading-snug">
                                {{ $venue->name }}
                            </h3>
                            <p class="mt-1 text-xs text-white/60 line-clamp-2">
                                {{ $venue->address }}
                            </p>
                            <div class="mt-4 pt-3 border-t border-white/15 flex items-end justify-between gap-3">
                                <div>
                                    <p class="text-xs text-white/55">Mulai dari</p>
                                    <p class="mt-1 text-sm font-medium font-mono tabular-nums text-white">
                                        Rp {{ number_format($minPrice, 0, ',', '.') }}/jam
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-medium font-mono tabular-nums text-white/75">
                                        ★ {{ $avgRating }}
                                        <span class="text-white/45">({{ $venue->reviews_count }})</span>
                                    </p>
                                    <a
                                        href="{{ route('venues.show', $venue) }}"
                                        class="mt-2 inline-block text-xs font-medium text-white underline underline-offset-4 hover:text-white/70"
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

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 sm:pt-28">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-5 border-b border-white/15 pb-6">
                <div>
                    <h2 class="home-display text-4xl sm:text-5xl leading-tight">
                        Tantangan Open Sparring Aktif
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm sm:text-base leading-relaxed text-white/65">
                        Lapangan sudah terkonfirmasi oleh pembuat jadwal. Ajukan tim Anda sesuai level permainan.
                    </p>
                </div>
                <a
                    href="{{ route('sparrings.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-medium text-white underline underline-offset-4 hover:text-white/70 whitespace-nowrap shrink-0"
                >
                    <span>Semua Jadwal Sparring</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                    </svg>
                </a>
            </div>

            @if ($openSparrings->isEmpty())
                <div class="py-10 text-center text-sm text-white/60">
                    Belum ada tantangan Open Sparring yang aktif saat ini.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-x-8">
                    @foreach ($openSparrings as $spr)
                        @php
                            $booking = $spr->booking;
                            $venue = $booking?->court?->venue;
                            $teamTitle = $spr->team_name ?: ('Tim ' . ($spr->creator?->name ?? 'ArenaBook'));
                        @endphp
                        <article class="border-t border-[#1e2c31] py-6 flex flex-col justify-between gap-6">
                            <div>
                                <p class="text-xs font-medium text-white/55">
                                    {{ $spr->sport?->name }} &middot; Level {{ ucfirst($spr->level) }} &middot; {{ $spr->players_needed }} Pemain/Tim
                                </p>
                                <h3 class="mt-3 text-xl font-medium text-white">
                                    {{ $teamTitle }}
                                </h3>
                                <p class="mt-2 text-sm text-white/65">
                                    {{ $spr->note ?: 'Siap bertanding secara sportif.' }}
                                </p>
                            </div>

                            <div class="space-y-3 text-sm">
                                <div class="flex items-center gap-2 text-white/75">
                                    <svg class="w-4 h-4 text-white/50 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                                        <line x1="16" x2="16" y1="2" y2="6" />
                                        <line x1="8" x2="8" y1="2" y2="6" />
                                        <line x1="3" x2="21" y1="10" y2="10" />
                                    </svg>
                                    <span class="font-mono tabular-nums text-xs">
                                        @if ($booking)
                                            {{ $booking->date->locale('id')->translatedFormat('D, j M Y') }} &middot;
                                            {{ substr($booking->start_time, 0, 5) }} – {{ substr($booking->end_time, 0, 5) }}
                                        @else
                                            -
                                        @endif
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-3 border-t border-white/15 pt-3 text-white/65">
                                    <span class="truncate">
                                        {{ $venue?->name }} ({{ $venue?->city }})
                                    </span>
                                    <span class="font-mono font-medium text-white shrink-0">
                                        {{ $spr->cost_share ? 'Rp ' . number_format($spr->cost_share, 0, ',', '.') : 'Gratis' }}
                                    </span>
                                </div>
                                <a
                                    href="{{ route('sparrings.index') }}"
                                    class="inline-flex min-h-11 items-center justify-center w-full mt-1 px-5 py-3 text-sm font-medium text-white border border-white/50 hover:bg-white hover:text-black rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-black"
                                >
                                    Ajukan Sebagai Lawan
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 sm:pt-28">
            <div class="max-w-3xl mb-10">
                <h2 class="home-display text-4xl sm:text-5xl leading-tight">
                    Alur Pemesanan &amp; Open Sparring
                </h2>
                <p class="mt-3 text-sm sm:text-base leading-relaxed text-white/65">
                    Dirancang agar pemain memesan slot dalam 5 langkah cepat tanpa risiko double-booking.
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-x-8">
                <div class="border-t border-white/20 pt-5 pb-8">
                    <h3 class="text-lg font-medium text-white">
                        01. Pilih Slot Jam Real-Time
                    </h3>
                    <p class="mt-3 text-sm text-white/65 leading-relaxed">
                        Filter berdasarkan cabang olahraga, kota, dan tanggal. Sistem memeriksa bentrok jadwal serta tarif jam sibuk secara otomatis sebelum mengunci slot.
                    </p>
                </div>
                <div class="border-t border-white/20 pt-5 pb-8">
                    <h3 class="text-lg font-medium text-white">
                        02. Unggah Bukti &amp; Verifikasi
                    </h3>
                    <p class="mt-3 text-sm text-white/65 leading-relaxed">
                        Unggah bukti transfer dalam batas waktu 60 menit. Pemilik venue memverifikasi pembayaran sehingga status pemesanan berubah menjadi Terkonfirmasi.
                    </p>
                </div>
                <div class="border-t border-white/20 pt-5 pb-8">
                    <h3 class="text-lg font-medium text-white">
                        03. Buka atau Ikuti Sparring
                    </h3>
                    <p class="mt-3 text-sm text-white/65 leading-relaxed">
                        Pemesanan terkonfirmasi dapat langsung dipublikasikan ke daftar Open Sparring. Terima satu tim lawan yang sesuai level permainan Anda.
                    </p>
                </div>
            </div>
        </section>
    </div>
@endsection

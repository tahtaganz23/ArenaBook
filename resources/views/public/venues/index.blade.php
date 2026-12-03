@extends('layouts.app')

@section('title', 'Daftar Venue Olahraga — ArenaBook')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="font-display text-4xl font-bold text-slate-900 tracking-tight">
                    Daftar Venue Olahraga
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Temukan lapangan futsal, badminton, dan mini soccer terverifikasi dengan ketersediaan slot real-time.
                </p>
            </div>
            <p class="text-xs font-mono tabular-nums text-slate-500">
                Menampilkan {{ $venues->total() }} venue terverifikasi
            </p>
        </div>

        {{-- Filter Bar --}}
        <form
            method="GET"
            action="{{ route('venues.index') }}"
            x-data="{ maxPrice: {{ $maxPrice }} }"
            class="bg-white border border-slate-200 rounded-xl p-5 space-y-4"
        >
            <input type="hidden" name="sport" value="{{ $sport }}" />

            <div class="flex flex-wrap items-center justify-between gap-4">
                {{-- Sport Segmented Filter --}}
                <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-lg overflow-x-auto">
                    @php
                        $sportTabs = collect([['slug' => 'all', 'name' => 'Semua Olahraga']])
                            ->merge($sports->map(fn ($s) => ['slug' => $s->slug, 'name' => $s->name]));
                    @endphp
                    @foreach ($sportTabs as $opt)
                        <a
                            href="{{ route('venues.index', array_merge(request()->except('page'), ['sport' => $opt['slug']])) }}"
                            class="px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap shrink-0 {{ $sport === $opt['slug'] ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                        >
                            {{ $opt['name'] }}
                        </a>
                    @endforeach
                </div>

                <a
                    href="{{ route('venues.index') }}"
                    class="text-xs font-semibold text-slate-600 hover:text-slate-900"
                >
                    Reset Filter
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 pt-2 border-t border-slate-100 items-end">
                <div>
                    <label for="filter-q" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Pencarian Nama / Lokasi
                    </label>
                    <div class="relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input
                            id="filter-q"
                            type="text"
                            name="q"
                            value="{{ $query }}"
                            placeholder="Ketik nama venue atau jalan..."
                            class="w-full pl-9 pr-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                </div>

                <div>
                    <label for="filter-city" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Kota
                    </label>
                    <select
                        id="filter-city"
                        name="city"
                        class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-emerald-600"
                    >
                        <option value="all" @selected($city === 'all')>Semua Kota</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c }}" @selected($city === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-max-price" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Tarif Maksimal / Jam:
                        <span
                            class="font-mono tabular-nums text-emerald-700"
                            x-text="new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(maxPrice)"
                        ></span>
                    </label>
                    <input
                        id="filter-max-price"
                        type="range"
                        name="max_price"
                        min="50000"
                        max="1000000"
                        step="25000"
                        x-model.number="maxPrice"
                        class="w-full accent-emerald-600 mt-2 cursor-pointer"
                    />
                </div>

                <button
                    type="submit"
                    class="w-full py-2.5 px-4 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer"
                >
                    Terapkan Filter
                </button>
            </div>
        </form>

        {{-- Venue Grid or Empty State --}}
        @if ($venues->isEmpty())
            <div class="bg-white border border-slate-200 rounded-xl p-12 text-center space-y-3">
                <p class="text-base font-semibold text-slate-900">
                    Tidak ada venue yang cocok dengan kriteria filter Anda.
                </p>
                <p class="text-sm text-slate-600">
                    Coba perluas rentang tarif maksimal atau pilih kota lain.
                </p>
                <a
                    href="{{ route('venues.index') }}"
                    class="inline-block mt-2 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg"
                >
                    Tampilkan Semua Venue
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($venues as $venue)
                    @php
                        $activeCourts = $venue->courts;
                        $relevantCourts = $sport === 'all'
                            ? $activeCourts
                            : $activeCourts->filter(fn ($c) => $c->sport?->slug === $sport);
                        $minPrice = $relevantCourts->min('price_per_hour') ?? $activeCourts->min('price_per_hour') ?? 0;
                        $maxPeak = $relevantCourts->map(fn ($c) => $c->peak_price ?: $c->price_per_hour)->max()
                            ?? $activeCourts->map(fn ($c) => $c->peak_price ?: $c->price_per_hour)->max()
                            ?? 0;
                        $sportNames = $activeCourts->pluck('sport.name')->filter()->unique()->values();
                        $avgRating = $venue->reviews_count > 0 ? number_format((float) $venue->reviews_avg_rating, 1) : 'Baru';
                        $facilities = is_array($venue->facilities) ? array_slice($venue->facilities, 0, 4) : [];
                    @endphp
                    <article class="bg-white border border-slate-200 rounded-xl overflow-hidden grid grid-cols-1 sm:grid-cols-12 hover:border-slate-300 transition-colors">
                        <div class="sm:col-span-5 aspect-[4/3] sm:aspect-auto sm:h-full bg-slate-100">
                            <x-venue-image
                                :src="$venue->photo_url"
                                :alt="$venue->name"
                                :title="$venue->name"
                            />
                        </div>
                        <div class="sm:col-span-7 p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                                    <span class="truncate">
                                        {{ $sportNames->implode(' · ') }} &middot; {{ $activeCourts->count() }} Lapangan
                                    </span>
                                    <span class="font-mono font-semibold text-slate-800 shrink-0">
                                        ★ {{ $avgRating }} ({{ $venue->reviews_count }})
                                    </span>
                                </div>

                                <h2 class="text-lg font-bold text-slate-900">
                                    {{ $venue->name }}
                                </h2>

                                <p class="text-xs text-slate-600 flex items-start gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                        <circle cx="12" cy="10" r="3" />
                                    </svg>
                                    <span>{{ $venue->address }}, {{ $venue->city }}</span>
                                </p>

                                @if (! empty($facilities))
                                    <p class="text-xs text-slate-500 line-clamp-2">
                                        {{ implode(' · ', $facilities) }}
                                    </p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] text-slate-500">Tarif per jam</p>
                                    <p class="text-sm font-bold font-mono tabular-nums text-slate-900">
                                        Rp {{ number_format($minPrice, 0, ',', '.') }} – Rp {{ number_format($maxPeak, 0, ',', '.') }}
                                    </p>
                                </div>
                                <a
                                    href="{{ route('venues.show', array_filter(['venue' => $venue, 'date' => request('date')])) }}"
                                    class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors whitespace-nowrap shrink-0"
                                >
                                    Cek Slot &amp; Pesan
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Pagination --}}
            @if ($venues->hasPages())
                <div class="pt-4 border-t border-slate-200">
                    {{ $venues->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection

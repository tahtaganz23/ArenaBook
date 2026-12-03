@extends('layouts.app')

@section('title', $venue->name . ' — ArenaBook')

@section('content')
    @php
        $avgRating = $venue->reviews_count > 0 ? number_format((float) $venue->reviews_avg_rating, 1) : 'Belum ada';
        $facilities = is_array($venue->facilities) ? $venue->facilities : [];
        $initialDateLabel = collect($dateChoices)->firstWhere('iso', $selectedDate)['full_label'] ?? $selectedDate;
        $canBook = auth()->check() && auth()->user()->isPlayer();
    @endphp

    <div
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10"
        x-data="venueSlotPicker({
            slotsEndpoint: @js(route('venues.slots', $venue)),
            courts: @js($courtsPayload),
            initialCourtId: @js($selectedCourt?->id),
            initialDate: @js($selectedDate),
            initialDateLabel: @js($initialDateLabel),
            initialSlots: @js($initialSlots),
            initialDayHours: @js($dayHours),
        })"
    >
        <div>
            <a
                href="{{ route('venues.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 19-7-7 7-7" />
                    <path d="M19 12H5" />
                </svg>
                <span>Kembali ke Daftar Venue</span>
            </a>
        </div>

        {{-- Venue Header Split --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
            <div class="lg:col-span-7 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 min-h-[280px]">
                <x-venue-image
                    :src="$venue->photo_url"
                    :alt="$venue->name"
                    :title="$venue->name"
                />
            </div>

            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 flex flex-col justify-between gap-6">
                <div class="space-y-3">
                    <p class="text-xs font-medium text-emerald-700">
                        {{ $venue->city }} &middot; ★ {{ $avgRating }} ({{ $venue->reviews_count }} Ulasan)
                    </p>
                    <h1 class="font-display text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                        {{ $venue->name }}
                    </h1>
                    <p class="text-xs text-slate-600 flex items-start gap-1.5">
                        <svg class="w-4 h-4 text-slate-400 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        <span>{{ $venue->address }}, {{ $venue->city }}</span>
                    </p>
                    <p class="text-sm text-slate-700 leading-relaxed pt-1">
                        {{ $venue->description }}
                    </p>
                </div>

                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-900 mb-1.5">
                            Fasilitas Tersedia
                        </p>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            {{ ! empty($facilities) ? implode(' · ', $facilities) : 'Fasilitas standar arena olahraga' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-900 mb-1">
                            Jam Operasional (<span x-text="dateLabel"></span>)
                        </p>
                        <p class="text-xs font-mono text-slate-600" x-text="operatingHoursText"></p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Interactive Slot Calendar & Booking Form (FR-12, FR-13, FR-14) --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl p-6 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">
                            Kalender Ketersediaan Slot
                        </h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Pilih lapangan, tanggal, lalu klik satu atau beberapa jam berurutan. Tarif jam sibuk berlaku sesuai jadwal peak-hour lapangan (18:00 – 22:00).
                        </p>
                    </div>
                </div>

                {{-- Step 1: Select Court --}}
                <div class="space-y-2">
                    <span class="block text-xs font-semibold text-slate-700">
                        1. Pilih Lapangan ({{ $courts->count() }})
                    </span>
                    @if ($courts->isEmpty())
                        <p class="text-sm text-slate-500">
                            Belum ada lapangan aktif pada venue ini.
                        </p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($courts as $crt)
                                <button
                                    type="button"
                                    @click="selectCourt({{ $crt->id }})"
                                    :class="selectedCourtId === {{ $crt->id }} ? 'border-emerald-600 bg-emerald-50/50' : 'border-slate-200 hover:border-slate-300 bg-white'"
                                    class="p-3.5 text-left rounded-xl border transition-colors cursor-pointer"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-slate-900">
                                            {{ $crt->name }}
                                        </span>
                                        <span class="text-xs font-medium text-emerald-700 shrink-0">
                                            {{ $crt->sport?->name }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1">
                                        {{ $crt->floor_type ?: 'Standar Arena' }}
                                    </p>
                                    <p class="text-xs font-mono tabular-nums text-slate-700 mt-2">
                                        Reguler Rp {{ number_format($crt->price_per_hour, 0, ',', '.') }}
                                        @if ($crt->peak_price)
                                            &middot; Peak Rp {{ number_format($crt->peak_price, 0, ',', '.') }}
                                        @endif
                                    </p>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Step 2: Select Date --}}
                <div class="space-y-2">
                    <span class="block text-xs font-semibold text-slate-700">
                        2. Pilih Tanggal Main
                    </span>
                    <div class="grid grid-cols-3 sm:grid-cols-7 gap-2">
                        @foreach ($dateChoices as $d)
                            <button
                                type="button"
                                @click="selectDate(@js($d['iso']), @js($d['full_label']))"
                                :class="selectedDate === @js($d['iso']) ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
                                class="py-2.5 px-2 rounded-lg border text-center transition-colors cursor-pointer"
                            >
                                <p
                                    class="text-[11px] font-medium"
                                    :class="selectedDate === @js($d['iso']) ? 'text-emerald-100' : 'text-slate-500'"
                                >
                                    {{ $d['day_short'] }}
                                </p>
                                <p class="text-xs font-bold font-mono tabular-nums mt-0.5">
                                    {{ $d['date_short'] }}
                                </p>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Step 3: Hourly Slot Grid --}}
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700">
                            3. Pilih Slot Jam (<span x-text="dateLabel"></span>)
                        </span>
                        <div class="flex items-center gap-4 text-[11px] text-slate-600">
                            <span>Tersedia = Dapat dipilih</span>
                            <span>&middot;</span>
                            <span>Dipesan / Diblokir = Terkunci</span>
                        </div>
                    </div>

                    <div x-show="loadingSlots" x-cloak class="p-6 border border-dashed border-slate-200 rounded-xl text-center text-xs text-slate-500">
                        Memuat ketersediaan slot...
                    </div>

                    <template x-if="!loadingSlots && slots.length === 0">
                        <p class="text-sm text-slate-500 p-6 border border-dashed border-slate-200 rounded-xl text-center">
                            Tidak ada slot tersedia untuk tanggal ini.
                        </p>
                    </template>

                    <div x-show="!loadingSlots && slots.length > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <template x-for="slot in slots" :key="slot.hour">
                            <button
                                type="button"
                                :disabled="slot.state !== 'available'"
                                :title="slot.reason || slot.label"
                                @click="toggleHour(slot.hour)"
                                :class="slotCardClass(slot)"
                                class="p-3 rounded-xl border text-left transition-colors"
                            >
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-bold font-mono tabular-nums" x-text="slot.label"></span>
                                </div>
                                <p
                                    class="text-xs font-mono tabular-nums mt-1"
                                    :class="isSelected(slot.hour) ? 'text-emerald-50' : (slot.state === 'available' ? 'text-slate-700' : 'text-slate-400')"
                                    x-text="formatIDR(slot.price)"
                                ></p>
                                <p
                                    class="text-[11px] mt-1 font-medium"
                                    :class="slotStatusClass(slot)"
                                    x-text="slotStatusText(slot)"
                                ></p>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Right Summary & Booking Confirmation Box --}}
            <aside class="lg:col-span-4 bg-white border border-slate-200 rounded-2xl p-6 space-y-5 lg:sticky lg:top-24">
                <h3 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3">
                    Ringkasan Pemesanan
                </h3>

                @if (session('booking_created_code'))
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2.5">
                        <div class="flex items-center gap-2 text-emerald-800 font-semibold text-sm">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <span>Slot Berhasil Dikunci!</span>
                        </div>
                        <p class="text-xs text-emerald-900 leading-relaxed">
                            Kode booking Anda:
                            <span class="font-mono font-bold">{{ session('booking_created_code') }}</span>.
                            Segera unggah bukti transfer dalam 60 menit agar jadwal tidak kedaluwarsa.
                        </p>
                        @if (Route::has('player.workspace'))
                            <a
                                href="{{ route('player.workspace') }}"
                                class="block text-center w-full py-2 px-3 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg"
                            >
                                Unggah Bukti Bayar Sekarang →
                            </a>
                        @endif
                    </div>
                @endif

                <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Venue</span>
                        <span class="font-semibold text-slate-900 text-right">{{ $venue->name }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Lapangan</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="activeCourtName"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tanggal</span>
                        <span class="font-mono text-slate-900 text-right" x-text="dateLabel"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Slot Jam</span>
                        <span class="font-mono text-slate-900 text-right" x-text="selectedRangeText"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Durasi</span>
                        <span class="font-mono tabular-nums text-slate-900" x-text="selectedHours.length + ' jam'"></span>
                    </div>
                </div>

                <div x-show="selectedHours.length > 1 && !isConsecutive" x-cloak class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                    Pilih jam yang berurutan (misal 19:00 dan 20:00) untuk satu pemesanan.
                </div>

                @if ($errors->any())
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                        @foreach ($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                    <span class="text-sm font-semibold text-slate-700">Total Pembayaran</span>
                    <span class="text-xl font-bold font-mono tabular-nums text-slate-900" x-text="formatIDR(totalPrice)"></span>
                </div>

                @auth
                    @if ($canBook)
                        <form method="POST" action="{{ route('bookings.store') }}">
                            @csrf
                            <input type="hidden" name="court_id" :value="selectedCourtId" />
                            <input type="hidden" name="date" :value="selectedDate" />
                            <template x-for="h in sortedHours" :key="h">
                                <input type="hidden" name="hours[]" :value="h" />
                            </template>
                            <button
                                type="submit"
                                :disabled="sortedHours.length === 0 || !isConsecutive"
                                class="w-full py-3 px-4 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-500 rounded-lg transition-colors cursor-pointer disabled:cursor-not-allowed"
                            >
                                Kunci Slot &amp; Pesan Sekarang
                            </button>
                        </form>
                    @else
                        <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                            Hanya akun dengan peran Pemain yang dapat memesan lapangan.
                        </div>
                    @endif
                @else
                    <button
                        type="button"
                        @click="authModalOpen = true; authTab = 'login'"
                        class="w-full py-3 px-4 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors cursor-pointer"
                    >
                        Masuk untuk Memesan
                    </button>
                @endauth

                <div class="flex items-start gap-2 text-[11px] text-slate-500 leading-relaxed">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="12 6 12 12 16 14" />
                    </svg>
                    <span>
                        Validasi anti-bentrok berjalan di sisi server. Pemesanan berstatus Menunggu Bayar otomatis kedaluwarsa setelah 60 menit.
                    </span>
                </div>
            </aside>
        </section>

        {{-- Reviews Section (FR-31) --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 space-y-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">
                        Ulasan Pemain Terverifikasi
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Hanya pemain dengan pemesanan berstatus Selesai yang dapat memberikan ulasan.
                    </p>
                </div>
                <div class="flex items-center gap-1.5 text-sm font-bold font-mono tabular-nums text-slate-900">
                    <svg class="w-4 h-4 fill-amber-400 text-amber-400" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                    </svg>
                    <span>{{ $avgRating }}</span>
                    <span class="text-slate-400 font-normal">({{ $venue->reviews_count }})</span>
                </div>
            </div>

            @if ($venue->reviews->isEmpty())
                <p class="text-sm text-slate-500 py-4">
                    Belum ada ulasan untuk venue ini.
                </p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($venue->reviews as $rev)
                        <div class="p-4 border border-slate-200 rounded-xl space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-slate-900">
                                    {{ $rev->user?->name ?? 'Pemain ArenaBook' }}
                                </span>
                                <span class="text-xs font-mono font-semibold text-amber-600">
                                    {{ str_repeat('★', $rev->rating) }}<span class="text-slate-300">{{ str_repeat('★', max(0, 5 - $rev->rating)) }}</span>
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 leading-relaxed">
                                {{ $rev->comment }}
                            </p>
                            <p class="text-[11px] font-mono text-slate-400">
                                {{ $rev->created_at?->locale('id')->translatedFormat('j M Y') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
    function venueSlotPicker(config) {
        return {
            slotsEndpoint: config.slotsEndpoint,
            courts: config.courts || [],
            selectedCourtId: config.initialCourtId,
            selectedDate: config.initialDate,
            dateLabel: config.initialDateLabel,
            slots: config.initialSlots || [],
            dayHours: config.initialDayHours || { open_time: 7, close_time: 23, is_closed: false },
            selectedHours: [],
            loadingSlots: false,

            get activeCourtName() {
                const c = this.courts.find((item) => item.id === this.selectedCourtId);
                return c ? c.name : '-';
            },

            get operatingHoursText() {
                if (this.dayHours.is_closed) return 'Tutup pada hari ini';
                const pad = (n) => String(n).padStart(2, '0');
                return `${pad(this.dayHours.open_time)}:00 – ${pad(this.dayHours.close_time)}:00 WIB`;
            },

            get sortedHours() {
                return [...this.selectedHours].sort((a, b) => a - b);
            },

            get isConsecutive() {
                const hrs = this.sortedHours;
                return hrs.every((h, idx) => idx === 0 || h === hrs[idx - 1] + 1);
            },

            get selectedRangeText() {
                const hrs = this.sortedHours;
                if (hrs.length === 0) return 'Belum dipilih';
                const pad = (n) => `${String(n).padStart(2, '0')}:00`;
                return `${pad(hrs[0])} – ${pad(hrs[hrs.length - 1] + 1)}`;
            },

            get totalPrice() {
                return this.slots
                    .filter((s) => this.selectedHours.includes(s.hour))
                    .reduce((sum, s) => sum + Number(s.price), 0);
            },

            isSelected(hour) {
                return this.selectedHours.includes(hour);
            },

            toggleHour(hour) {
                if (this.selectedHours.includes(hour)) {
                    this.selectedHours = this.selectedHours.filter((h) => h !== hour);
                } else {
                    this.selectedHours = [...this.selectedHours, hour].sort((a, b) => a - b);
                }
            },

            async selectCourt(courtId) {
                this.selectedCourtId = courtId;
                this.selectedHours = [];
                await this.fetchSlots();
            },

            async selectDate(isoDate, label) {
                this.selectedDate = isoDate;
                this.dateLabel = label;
                this.selectedHours = [];
                await this.fetchSlots();
            },

            async fetchSlots() {
                if (!this.selectedCourtId) return;
                this.loadingSlots = true;
                try {
                    const params = new URLSearchParams({
                        court_id: String(this.selectedCourtId),
                        date: this.selectedDate,
                    });
                    const res = await fetch(`${this.slotsEndpoint}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.slots = data.slots || [];
                        this.dayHours = data.operating_hours || this.dayHours;
                        if (data.date_label) this.dateLabel = data.date_label;
                    }
                } finally {
                    this.loadingSlots = false;
                }
            },

            formatIDR(amount) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0,
                }).format(amount || 0);
            },

            slotCardClass(slot) {
                if (this.isSelected(slot.hour)) {
                    return 'border-emerald-600 bg-emerald-600 text-white cursor-pointer';
                }
                if (slot.state === 'booked') {
                    return 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed';
                }
                if (slot.state === 'blocked') {
                    return 'border-rose-200 bg-rose-50/70 text-rose-700 cursor-not-allowed';
                }
                if (slot.state === 'past') {
                    return 'border-slate-100 bg-slate-50 text-slate-400 cursor-not-allowed';
                }
                return 'border-slate-200 bg-white text-slate-900 hover:border-emerald-600 cursor-pointer';
            },

            slotStatusClass(slot) {
                if (this.isSelected(slot.hour)) return 'text-white';
                if (slot.state === 'blocked') return 'text-rose-700';
                if (slot.state === 'available' && slot.is_peak) return 'text-amber-700';
                if (slot.state === 'available') return 'text-emerald-700';
                return 'text-slate-400';
            },

            slotStatusText(slot) {
                if (this.isSelected(slot.hour)) return 'Dipilih';
                if (slot.state === 'booked') return 'Dipesan';
                if (slot.state === 'blocked') return 'Diblokir';
                if (slot.state === 'past') return 'Lewat';
                return slot.is_peak ? 'Tersedia · Jam Sibuk' : 'Tersedia';
            },
        };
    }
</script>
@endpush

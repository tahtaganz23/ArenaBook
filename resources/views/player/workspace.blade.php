@php
    $bookingStatuses = [
        'all' => 'Semua',
        'pending' => 'Menunggu Bayar',
        'paid' => 'Menunggu Verifikasi',
        'confirmed' => 'Terkonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];
    $statusStyles = [
        'pending' => 'text-amber-700 bg-amber-50',
        'paid' => 'text-sky-700 bg-sky-50',
        'confirmed' => 'text-emerald-700 bg-emerald-50',
        'completed' => 'text-slate-700 bg-slate-100',
        'cancelled' => 'text-rose-700 bg-rose-50',
        'expired' => 'text-slate-500 bg-slate-100',
    ];
    $statusLabels = [
        'pending' => 'Menunggu Bayar',
        'paid' => 'Menunggu Verifikasi',
        'confirmed' => 'Terkonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];
    $sparringStatusLabels = [
        'open' => 'Mencari Lawan',
        'matched' => 'Lawan Ditemukan',
        'closed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
    $levelLabels = [
        'pemula' => 'Pemula',
        'menengah' => 'Menengah',
        'mahir' => 'Mahir',
    ];
@endphp

@extends('layouts.app')

@section('title', 'Workspace Pemain — ArenaBook')

@section('content')
    <div
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-7"
        x-data="{
            activeModal: null,
            formAction: '',
            bookingCode: '',
            bookingAmount: '',
            playersNeeded: @js(old('players_needed', 5)),
            costShare: @js(old('cost_share', '')),
            previewUrl: '',
            fileName: '',
            fileError: '',
            openModal(name, action, code, details = {}) {
                this.activeModal = name;
                this.formAction = action;
                this.bookingCode = code;
                this.bookingAmount = details.amount || '';
                this.playersNeeded = details.players || 5;
                this.costShare = details.costShare ?? '';
                if (this.$refs.sparringBookingId) {
                    this.$refs.sparringBookingId.value = details.bookingId || '';
                }
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = '';
                this.fileName = '';
                this.fileError = '';
            },
            previewFile(event) {
                const file = event.target.files[0];
                this.fileError = '';
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = '';
                this.fileName = '';
                if (!file) return;
                if (!['image/jpeg', 'image/png'].includes(file.type)) {
                    this.fileError = 'Format file harus JPG atau PNG.';
                    event.target.value = '';
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    this.fileError = 'Ukuran file maksimal 2 MB.';
                    event.target.value = '';
                    return;
                }
                this.fileName = file.name;
                this.previewUrl = URL.createObjectURL(file);
            }
        }"
        x-on:keydown.escape.window="activeModal = null"
    >
        <header class="flex flex-col gap-5 border-b border-slate-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-3xl">
                <h1 class="font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">
                    Aktivitas Pemain <span class="text-slate-400">—</span> {{ auth()->user()->name }}
                </h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Kelola pemesanan lapangan, pembayaran, Open Sparring, dan ulasan venue Anda.
                </p>
            </div>

            <nav class="flex w-fit max-w-full items-center gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1" aria-label="Aktivitas pemain">
                <a
                    href="{{ route('player.workspace', ['tab' => 'bookings']) }}"
                    @class([
                        'whitespace-nowrap rounded-md px-4 py-2 text-xs font-semibold transition-colors',
                        'bg-white text-slate-900 shadow-sm' => $tab === 'bookings',
                        'text-slate-600 hover:text-slate-900' => $tab !== 'bookings',
                    ])
                    @if ($tab === 'bookings') aria-current="page" @endif
                >
                    Riwayat Pemesanan <span class="font-mono tabular-nums">({{ $bookingCount }})</span>
                </a>
                <a
                    href="{{ route('player.workspace', ['tab' => 'sparrings']) }}"
                    @class([
                        'whitespace-nowrap rounded-md px-4 py-2 text-xs font-semibold transition-colors',
                        'bg-white text-slate-900 shadow-sm' => $tab === 'sparrings',
                        'text-slate-600 hover:text-slate-900' => $tab !== 'sparrings',
                    ])
                    @if ($tab === 'sparrings') aria-current="page" @endif
                >
                    Sparring Saya <span class="font-mono tabular-nums">({{ $myCreatedSparrings->count() }})</span>
                </a>
            </nav>
        </header>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <p class="font-semibold">Periksa kembali data yang Anda kirim.</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($tab === 'bookings')
            <section class="space-y-5" aria-labelledby="bookings-heading">
                <h2 id="bookings-heading" class="sr-only">Riwayat pemesanan</h2>

                <nav class="flex w-fit max-w-full items-center gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1" aria-label="Filter status pemesanan">
                    @foreach ($bookingStatuses as $key => $label)
                        <a
                            href="{{ route('player.workspace', ['tab' => 'bookings', 'status' => $key]) }}"
                            @class([
                                'whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold transition-colors',
                                'bg-white text-slate-900 shadow-sm' => $status === $key,
                                'text-slate-600 hover:text-slate-900' => $status !== $key,
                            ])
                            @if ($status === $key) aria-current="page" @endif
                        >{{ $label }}</a>
                    @endforeach
                </nav>

                @forelse ($bookings as $booking)
                    @php
                        $court = $booking->court;
                        $venue = $court?->venue;
                        $activeSparring = $booking->sparring
                            && in_array($booking->sparring->status, ['open', 'matched'], true);
                        $canCreateSparring = $booking->status === 'confirmed'
                            && ! $booking->sparring
                            && ! $booking->isPast();
                        $canCancel = in_array($booking->status, ['pending', 'paid'], true)
                            || ($booking->status === 'confirmed' && $booking->isCancellable());
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-mono font-bold text-slate-900">{{ $booking->code }}</span>
                                    <span class="text-slate-300" aria-hidden="true">·</span>
                                    <span @class([
                                        'rounded-full px-2.5 py-1 font-semibold',
                                        $statusStyles[$booking->status] ?? 'bg-slate-100 text-slate-600',
                                    ])>{{ $statusLabels[$booking->status] ?? ucfirst($booking->status) }}</span>
                                    @if ($booking->status === 'pending' && $booking->expires_at)
                                        <span
                                            class="font-mono tabular-nums text-amber-700"
                                            x-data="{
                                                expiresAt: {{ $booking->expires_at->timestamp }},
                                                minutesLeft: 0,
                                                tick() {
                                                    this.minutesLeft = Math.max(0, Math.ceil((this.expiresAt * 1000 - Date.now()) / 60000));
                                                }
                                            }"
                                            x-init="tick(); setInterval(() => tick(), 30000)"
                                        >
                                            Sisa waktu bayar: <span x-text="minutesLeft"></span> menit
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-lg font-bold text-slate-900">
                                    {{ $venue?->name ?? 'Venue' }} <span class="text-slate-400">—</span> {{ $court?->name ?? 'Lapangan' }}
                                </h3>
                                <p class="flex flex-wrap items-center gap-x-1.5 text-xs text-slate-600">
                                    <span class="font-mono tabular-nums">
                                        {{ $booking->date->locale('id')->translatedFormat('D, j M Y') }}
                                        · {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}
                                    </span>
                                    <span aria-hidden="true">·</span>
                                    <span class="font-mono font-bold tabular-nums text-slate-900">
                                        Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                    </span>
                                </p>

                                @if ($booking->payment?->status === 'rejected' && $booking->payment->note)
                                    <p class="text-xs font-medium text-rose-700">
                                        Alasan penolakan: {{ $booking->payment->note }}
                                    </p>
                                @endif
                                @if ($activeSparring)
                                    <p class="text-xs font-medium text-emerald-700">
                                        Terhubung dengan Open Sparring: {{ $booking->sparring->team_name }}
                                        ({{ $sparringStatusLabels[$booking->sparring->status] ?? $booking->sparring->status }})
                                    </p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if ($booking->status === 'pending')
                                    <button
                                        type="button"
                                        x-on:click="openModal('payment', @js(route('bookings.payment.store', $booking)), @js($booking->code), { amount: @js('Rp '.number_format($booking->total_price, 0, ',', '.')) })"
                                        class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                                    >Unggah Bukti Bayar</button>
                                @endif

                                @if ($canCreateSparring)
                                    <button
                                        type="button"
                                        x-on:click="openModal('sparring', @js(route('sparrings.store')), @js($booking->code), { bookingId: @js($booking->id), players: @js($court?->sport?->slug === 'mini-soccer' ? 7 : ($court?->sport?->slug === 'badminton' ? 2 : 5)), costShare: @js((int) round($booking->total_price / 2)) })"
                                        class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                                    >Cari Lawan (Open Sparring)</button>
                                @endif

                                @if (in_array($booking->status, ['confirmed', 'completed'], true))
                                    <a
                                        href="{{ route('bookings.receipt', $booking) }}"
                                        class="rounded-lg bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700"
                                    >Bukti Booking</a>
                                @endif

                                @if ($booking->status === 'completed' && ! $booking->review)
                                    <button
                                        type="button"
                                        x-on:click="openModal('review', @js(route('bookings.reviews.store', $booking)), @js($booking->code))"
                                        class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
                                    >Beri Ulasan</button>
                                @elseif ($booking->review)
                                    <span class="px-2 text-xs font-medium text-emerald-700">Sudah Diulas</span>
                                @endif

                                @if ($canCancel)
                                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="rounded-lg bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700"
                                        >Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
                        <h3 class="text-base font-semibold text-slate-900">Belum ada pemesanan pada filter ini.</h3>
                        <p class="mt-1 text-sm text-slate-600">Cari venue dan pilih jadwal yang cocok untuk mulai bermain.</p>
                        <a
                            href="{{ route('venues.index') }}"
                            class="mt-5 inline-flex rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                        >Cari Lapangan Sekarang</a>
                    </div>
                @endforelse
            </section>
        @else
            <div class="space-y-10">
                <section class="space-y-4" aria-labelledby="my-sparrings-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 id="my-sparrings-heading" class="font-display text-2xl font-bold text-slate-900 sm:text-3xl">
                                Postingan Sparring Saya
                            </h2>
                            <p class="mt-1 text-sm text-slate-600">Tinjau permintaan dari tim lain dan kelola hasil pertandingan.</p>
                        </div>
                        <span class="font-mono text-xs tabular-nums text-slate-500">{{ $myCreatedSparrings->count() }} postingan</span>
                    </div>

                    @forelse ($myCreatedSparrings as $sparring)
                        @php
                            $booking = $sparring->booking;
                            $court = $booking?->court;
                            $venue = $court?->venue;
                        @endphp
                        <article class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                            <div class="flex flex-col gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1.5">
                                    <p class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        <span>{{ $sparring->sport?->name ?? 'Olahraga' }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span>{{ $levelLabels[$sparring->level] ?? $sparring->level }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span class="font-semibold text-emerald-700">{{ $sparringStatusLabels[$sparring->status] ?? $sparring->status }}</span>
                                    </p>
                                    <h3 class="text-lg font-bold text-slate-900">
                                        {{ $sparring->team_name }} <span class="text-slate-400">—</span> {{ $venue?->name ?? 'Venue' }}
                                    </h3>
                                    <p class="font-mono text-xs tabular-nums text-slate-600">
                                        @if ($booking)
                                            {{ $booking->date->locale('id')->translatedFormat('D, j M Y') }}
                                            · {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}
                                        @else
                                            Jadwal tidak tersedia
                                        @endif
                                    </p>
                                    @if ($sparring->note)
                                        <p class="max-w-3xl pt-1 text-sm leading-6 text-slate-600">{{ $sparring->note }}</p>
                                    @endif
                                </div>

                                @if ($sparring->status === 'matched')
                                    <button
                                        type="button"
                                        x-on:click="openModal('result', @js(route('sparrings.close', $sparring)), @js($sparring->team_name))"
                                        class="shrink-0 rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
                                    >Tutup &amp; Catat Skor</button>
                                @endif
                            </div>

                            <div class="pt-4">
                                <h4 class="text-xs font-semibold text-slate-700">
                                    Permintaan masuk <span class="font-mono tabular-nums">({{ $sparring->requests->count() }})</span>
                                </h4>
                                @forelse ($sparring->requests as $sparringRequest)
                                    <div class="mt-3 flex flex-col gap-3 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p class="text-sm font-bold text-slate-900">
                                                {{ $sparringRequest->team_name ?: $sparringRequest->user?->name ?: 'Tim lawan' }}
                                                <span @class([
                                                    'ml-1 text-xs font-semibold',
                                                    'text-emerald-700' => $sparringRequest->status === 'accepted',
                                                    'text-rose-700' => $sparringRequest->status === 'rejected',
                                                    'text-amber-700' => $sparringRequest->status === 'pending',
                                                ])>
                                                    {{ ['accepted' => 'Diterima', 'rejected' => 'Ditolak', 'pending' => 'Menunggu keputusan'][$sparringRequest->status] ?? $sparringRequest->status }}
                                                </span>
                                            </p>
                                            @if ($sparringRequest->message)
                                                <p class="mt-1 text-xs leading-5 text-slate-600">{{ $sparringRequest->message }}</p>
                                            @endif
                                        </div>
                                        @if ($sparring->status === 'open' && $sparringRequest->status === 'pending')
                                            <div class="flex shrink-0 items-center gap-2">
                                                <form method="POST" action="{{ route('sparring-requests.respond', $sparringRequest) }}">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="accepted">
                                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700">
                                                        Terima Lawan
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('sparring-requests.respond', $sparringRequest) }}">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="rejected">
                                                    <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100">
                                                        Tolak
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500">Belum ada tim lawan yang mengajukan permintaan.</p>
                                @endforelse
                            </div>
                        </article>
                    @empty
                        <div class="rounded-xl border border-slate-200 bg-white px-6 py-10 text-center">
                            <h3 class="text-sm font-semibold text-slate-900">Anda belum membuat jadwal Open Sparring.</h3>
                            <p class="mx-auto mt-1 max-w-xl text-xs leading-5 text-slate-600">
                                Buka Riwayat Pemesanan, pilih jadwal berstatus Terkonfirmasi, lalu pilih Cari Lawan.
                            </p>
                            <a href="{{ route('player.workspace', ['tab' => 'bookings', 'status' => 'confirmed']) }}" class="mt-4 inline-flex text-xs font-semibold text-emerald-700 hover:text-emerald-800">
                                Lihat pemesanan terkonfirmasi
                            </a>
                        </div>
                    @endforelse
                </section>

                <section class="space-y-4" aria-labelledby="outgoing-requests-heading">
                    <div>
                        <h2 id="outgoing-requests-heading" class="font-display text-2xl font-bold text-slate-900 sm:text-3xl">
                            Pengajuan Sparring Saya
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">Pantau permintaan yang Anda kirim ke tim lain.</p>
                    </div>

                    @forelse ($myOutgoingRequests as $sparringRequest)
                        @php
                            $sparring = $sparringRequest->sparring;
                            $booking = $sparring?->booking;
                            $venue = $booking?->court?->venue;
                            $requestStatus = [
                                'accepted' => ['Diterima', 'text-emerald-700'],
                                'rejected' => ['Ditolak', 'text-rose-700'],
                                'pending' => ['Menunggu konfirmasi', 'text-amber-700'],
                            ][$sparringRequest->status] ?? [$sparringRequest->status, 'text-slate-600'];
                        @endphp
                        <article class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1">
                                <h3 class="text-sm font-bold text-slate-900">
                                    Melawan {{ $sparring?->team_name ?? 'Tim' }} <span class="font-normal text-slate-500">(sebagai {{ $sparringRequest->team_name }})</span>
                                </h3>
                                <p class="text-xs text-slate-600">
                                    {{ $venue?->name ?? 'Venue' }}
                                    @if ($booking)
                                        · {{ $booking->date->locale('id')->translatedFormat('D, j M Y') }}
                                        · {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}
                                    @endif
                                </p>
                            </div>
                            <span class="text-xs font-semibold {{ $requestStatus[1] }}">{{ $requestStatus[0] }}</span>
                        </article>
                    @empty
                        <p class="rounded-xl border border-slate-200 bg-white px-5 py-6 text-sm text-slate-500">
                            Anda belum mengajukan permintaan bergabung pada jadwal sparring lain.
                        </p>
                    @endforelse
                </section>
            </div>
        @endif

        <div
            x-cloak
            x-show="activeModal === 'payment'"
            x-on:click.self="activeModal = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="payment-modal-title"
        >
            <section class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl">
                <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 id="payment-modal-title" class="text-base font-bold text-slate-900">Unggah Bukti Transfer</h2>
                    <button type="button" x-on:click="activeModal = null" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Tutup">
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg">
                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </button>
                </header>
                <form method="POST" enctype="multipart/form-data" x-bind:action="formAction" class="space-y-4 p-5">
                    @csrf
                    <input type="hidden" name="booking_code" x-bind:value="bookingCode">
                    <p class="text-xs text-slate-600">Pemesanan <span class="font-mono font-semibold text-slate-900" x-text="bookingCode"></span></p>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <p class="text-xs text-slate-600">Total tagihan</p>
                        <p class="mt-1 font-mono text-lg font-bold tabular-nums text-slate-900" x-text="bookingAmount"></p>
                        <p class="mt-1 text-xs text-slate-600">Format bukti: JPG atau PNG, maksimal 2 MB.</p>
                    </div>
                    <div x-show="fileError" x-text="fileError" class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs font-medium text-rose-800" role="alert"></div>
                    <label class="block text-xs font-semibold text-slate-700">
                        Pilih gambar bukti transfer
                        <input
                            type="file"
                            name="proof"
                            accept="image/jpeg,image/png"
                            required
                            x-on:change="previewFile($event)"
                            class="mt-2 block w-full text-xs font-normal text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-800 hover:file:bg-slate-200"
                        >
                    </label>
                    <div x-show="previewUrl" class="overflow-hidden rounded-lg border border-slate-200">
                        <img x-bind:src="previewUrl" x-bind:alt="fileName" class="aspect-video w-full bg-slate-100 object-contain">
                        <p x-text="fileName" class="truncate px-3 py-2 font-mono text-xs text-slate-600"></p>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" x-on:click="activeModal = null" class="rounded-lg bg-slate-100 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Kirim Bukti</button>
                    </div>
                </form>
            </section>
        </div>

        <div
            x-cloak
            x-show="activeModal === 'sparring'"
            x-on:click.self="activeModal = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sparring-modal-title"
        >
            <section class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl">
                <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 id="sparring-modal-title" class="text-base font-bold text-slate-900">Buat Open Sparring</h2>
                    <button type="button" x-on:click="activeModal = null" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Tutup">
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg">
                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </button>
                </header>
                <form method="POST" x-bind:action="formAction" class="space-y-4 p-5">
                    @csrf
                    <input x-ref="sparringBookingId" type="hidden" name="booking_id">
                    <p class="text-xs text-slate-600">Berasal dari pemesanan <span class="font-mono font-semibold text-slate-900" x-text="bookingCode"></span></p>
                    <label class="block text-xs font-semibold text-slate-700">
                        Nama tim
                        <input name="team_name" value="{{ old('team_name') }}" required maxlength="100" placeholder="Contoh: Garuda Kemang FC" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block text-xs font-semibold text-slate-700">
                            Level permainan
                            <select name="level" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                                <option value="pemula" @selected(old('level') === 'pemula')>Pemula</option>
                                <option value="menengah" @selected(old('level', 'menengah') === 'menengah')>Menengah</option>
                                <option value="mahir" @selected(old('level') === 'mahir')>Mahir</option>
                            </select>
                        </label>
                        <label class="block text-xs font-semibold text-slate-700">
                            Pemain per tim
                            <input name="players_needed" type="number" min="1" max="15" x-bind:value="playersNeeded" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                        </label>
                    </div>
                    <label class="block text-xs font-semibold text-slate-700">
                        Patungan lawan (opsional, Rp)
                        <input name="cost_share" type="number" min="0" step="5000" x-bind:value="costShare" placeholder="Kosongkan jika tidak ada" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </label>
                    <label class="block text-xs font-semibold text-slate-700">
                        Catatan tambahan
                        <textarea name="note" rows="3" maxlength="1000" placeholder="Informasi yang perlu diketahui tim lawan" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">{{ old('note') }}</textarea>
                    </label>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" x-on:click="activeModal = null" class="rounded-lg bg-slate-100 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Publikasikan</button>
                    </div>
                </form>
            </section>
        </div>

        <div
            x-cloak
            x-show="activeModal === 'review'"
            x-on:click.self="activeModal = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="review-modal-title"
        >
            <section class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl">
                <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 id="review-modal-title" class="text-base font-bold text-slate-900">Ulasan Venue</h2>
                    <button type="button" x-on:click="activeModal = null" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Tutup">
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg">
                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </button>
                </header>
                <form method="POST" x-bind:action="formAction" class="space-y-4 p-5">
                    @csrf
                    <p class="text-xs text-slate-600">Booking <span class="font-mono font-semibold text-slate-900" x-text="bookingCode"></span></p>
                    <label class="block text-xs font-semibold text-slate-700">
                        Rating
                        <select name="rating" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @foreach (range(5, 1) as $rating)
                                <option value="{{ $rating }}" @selected(old('rating', 5) == $rating)>{{ $rating }} / 5</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-slate-700">
                        Ceritakan pengalaman bermain
                        <textarea name="comment" rows="4" required maxlength="1000" placeholder="Kondisi lapangan, pencahayaan, fasilitas venue..." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">{{ old('comment') }}</textarea>
                    </label>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" x-on:click="activeModal = null" class="rounded-lg bg-slate-100 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200">Batal</button>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">Kirim Ulasan</button>
                    </div>
                </form>
            </section>
        </div>

        <div
            x-cloak
            x-show="activeModal === 'result'"
            x-on:click.self="activeModal = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="result-modal-title"
        >
            <section class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl">
                <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 id="result-modal-title" class="text-base font-bold text-slate-900">Catat Hasil Pertandingan</h2>
                    <button type="button" x-on:click="activeModal = null" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Tutup">
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg">
                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </button>
                </header>
                <form method="POST" x-bind:action="formAction" class="space-y-4 p-5">
                    @csrf
                    <p class="text-xs text-slate-600">Sparring <span class="font-semibold text-slate-900" x-text="bookingCode"></span></p>
                    <label class="block text-xs font-semibold text-slate-700">
                        Skor akhir
                        <input name="match_score" value="{{ old('match_score') }}" required maxlength="50" placeholder="Contoh: 5 - 4" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </label>
                    <label class="block text-xs font-semibold text-slate-700">
                        Sportivitas tim lawan
                        <select name="sportsmanship_rating" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @foreach (range(5, 1) as $rating)
                                <option value="{{ $rating }}" @selected(old('sportsmanship_rating', 5) == $rating)>{{ $rating }} / 5 bintang</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" x-on:click="activeModal = null" class="rounded-lg bg-slate-100 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200">Batal</button>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">Simpan &amp; Tutup</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

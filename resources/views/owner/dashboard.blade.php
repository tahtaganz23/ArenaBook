@php
    $tabs = [
        'overview' => 'Ringkasan & laporan',
        'payments' => 'Verifikasi bayar ('.$payments->count().')',
        'venues' => 'Venue & lapangan',
        'schedule' => 'Jam & blokir slot',
    ];
    $bookingStatuses = [
        'pending' => 'Menunggu bayar',
        'paid' => 'Menunggu verifikasi',
        'confirmed' => 'Terkonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];
    $days = \App\Models\OperatingHour::DAY_NAMES;
    $weekOrder = [1, 2, 3, 4, 5, 6, 0];
@endphp
@extends('layouts.app')

@section('title', 'Dasbor Pemilik Venue — ArenaBook')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <aside class="rounded-xl border border-slate-200 bg-white p-3">
                <div class="mb-2 border-b border-slate-100 px-3 py-2.5">
                    <p class="text-xs text-slate-500">Pemilik Venue</p>
                    <p class="truncate text-sm font-bold text-slate-900">{{ auth()->user()->name }}</p>
                </div>
                <nav class="flex gap-1 overflow-x-auto lg:block lg:space-y-1" aria-label="Menu dasbor pemilik">
                    @foreach ($tabs as $key => $label)
                        <a
                            href="{{ route('owner.dashboard', ['tab' => $key]) }}"
                            @class([
                                'block shrink-0 whitespace-nowrap rounded-lg px-3 py-2.5 text-xs font-semibold transition-colors lg:block',
                                'bg-slate-900 text-white' => $tab === $key,
                                'text-slate-700 hover:bg-slate-100' => $tab !== $key,
                            ])
                            @if ($tab === $key) aria-current="page" @endif
                        >{{ $label }}</a>
                    @endforeach
                </nav>
            </aside>

            <main class="min-w-0 space-y-6">
                @if ($errors->any())
                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">Periksa kembali data yang dikirim.</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($tab === 'overview')
                    <section class="space-y-5">
                        <header class="flex flex-col gap-4 border-b border-slate-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Dasbor Pendapatan &amp; Okupansi</h1>
                                <p class="mt-1 text-sm text-slate-600">Performa booking dan lapangan milik {{ auth()->user()->name }}.</p>
                            </div>
                            <nav class="flex w-fit items-center gap-1 rounded-lg bg-slate-100 p-1" aria-label="Periode laporan">
                                @foreach (['today' => 'Hari ini', 'week' => '7 hari', 'month' => '30 hari'] as $periodKey => $label)
                                    <a
                                        href="{{ route('owner.dashboard', ['tab' => 'overview', 'period' => $periodKey]) }}"
                                        @class([
                                            'whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold',
                                            'bg-white text-slate-900 shadow-sm' => $period === $periodKey,
                                            'text-slate-600 hover:text-slate-900' => $period !== $periodKey,
                                        ])
                                        @if ($period === $periodKey) aria-current="page" @endif
                                    >{{ $label }}</a>
                                @endforeach
                            </nav>
                        </header>

                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Total Pemesanan</h2>
                                <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900">{{ $bookings->count() }}</p>
                            </article>
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Pendapatan Terkonfirmasi</h2>
                                <p class="mt-2 font-mono text-xl font-bold tabular-nums text-emerald-700">Rp {{ number_format($revenue, 0, ',', '.') }}</p>
                            </article>
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Okupansi Lapangan</h2>
                                <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900">{{ $occupancyRate }}%</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $activeCourtCount }} lapangan aktif · {{ $capacityHours }} jam kapasitas</p>
                            </article>
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Menunggu Verifikasi</h2>
                                <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-amber-700">{{ $payments->count() }}</p>
                                @if ($payments->isNotEmpty())
                                    <a href="{{ route('owner.dashboard', ['tab' => 'payments']) }}" class="mt-1 inline-block text-xs font-semibold text-emerald-700 hover:underline">Tinjau pembayaran</a>
                                @endif
                            </article>
                        </div>

                        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                                <h2 class="text-sm font-bold text-slate-900">Performa per Lapangan</h2>
                                <span class="font-mono text-xs tabular-nums text-slate-500">{{ $venues->sum(fn ($venue) => $venue->courts->count()) }} terdaftar</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[700px] text-left text-xs">
                                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                                        <tr>
                                            <th class="px-4 py-3 font-semibold">Lapangan</th>
                                            <th class="px-4 py-3 font-semibold">Venue</th>
                                            <th class="px-4 py-3 font-semibold">Olahraga</th>
                                            <th class="px-4 py-3 text-right font-semibold">Tarif / jam</th>
                                            <th class="px-4 py-3 text-right font-semibold">Booking aktif</th>
                                            <th class="px-4 py-3 text-right font-semibold">Pendapatan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($venues as $venue)
                                            @foreach ($venue->courts as $court)
                                                @php
                                                    $courtBookings = $bookings->where('court_id', $court->id)
                                                        ->whereIn('status', ['confirmed', 'completed']);
                                                @endphp
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $court->name }}</td>
                                                    <td class="px-4 py-3 text-slate-600">{{ $venue->name }}</td>
                                                    <td class="px-4 py-3 text-slate-600">{{ $court->sport?->name ?? '—' }}</td>
                                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-700">Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}</td>
                                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-900">{{ $courtBookings->count() }}</td>
                                                    <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-emerald-700">Rp {{ number_format($courtBookings->sum('total_price'), 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        @empty
                                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada venue atau lapangan untuk ditampilkan.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="border-b border-slate-200 px-5 py-4">
                                <h2 class="text-sm font-bold text-slate-900">Riwayat Pemesanan Periode Ini</h2>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[760px] text-left text-xs">
                                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                                        <tr><th class="px-4 py-3 font-semibold">Kode</th><th class="px-4 py-3 font-semibold">Pemain</th><th class="px-4 py-3 font-semibold">Lapangan</th><th class="px-4 py-3 font-semibold">Jadwal</th><th class="px-4 py-3 font-semibold">Status</th><th class="px-4 py-3 text-right font-semibold">Total</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($recentBookings as $booking)
                                            <tr>
                                                <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $booking->code }}</td>
                                                <td class="px-4 py-3 text-slate-700">{{ $booking->user?->name ?? '—' }}</td>
                                                <td class="px-4 py-3 text-slate-600">{{ $booking->court?->name ?? '—' }}</td>
                                                <td class="px-4 py-3 font-mono tabular-nums text-slate-600">{{ $booking->date->locale('id')->translatedFormat('D, j M') }} · {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}</td>
                                                <td class="px-4 py-3 font-semibold {{ $booking->status === 'confirmed' || $booking->status === 'completed' ? 'text-emerald-700' : ($booking->status === 'paid' ? 'text-sky-700' : 'text-slate-600') }}">{{ $bookingStatuses[$booking->status] ?? $booking->status }}</td>
                                                <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-slate-900">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada pemesanan pada periode ini.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </section>
                @elseif ($tab === 'payments')
                    <section class="space-y-5">
                        <header class="border-b border-slate-200 pb-4">
                            <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Verifikasi Pembayaran Masuk</h1>
                            <p class="mt-1 text-sm text-slate-600">Tinjau bukti transfer pemain. Persetujuan akan mengonfirmasi pemesanan.</p>
                        </header>
                        @forelse ($payments as $booking)
                            <article class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-[minmax(0,1fr)_18rem]">
                                <div class="space-y-3">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-mono font-bold text-sky-700">{{ $booking->code }}</span>
                                        <span class="rounded-full bg-sky-50 px-2.5 py-1 font-semibold text-sky-700">Menunggu Verifikasi</span>
                                    </div>
                                    <h2 class="text-base font-bold text-slate-900">{{ $booking->user?->name ?? 'Pemain' }} <span class="font-normal text-slate-500">{{ $booking->user?->phone }}</span></h2>
                                    <p class="text-sm text-slate-600">{{ $booking->court?->venue?->name }} — {{ $booking->court?->name }}</p>
                                    <p class="font-mono text-xs tabular-nums text-slate-600">{{ $booking->date->locale('id')->translatedFormat('D, j M Y') }} · {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}</p>
                                    <p class="font-mono text-lg font-bold tabular-nums text-slate-900">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                    @if ($booking->payment?->note)
                                        <p class="text-xs text-rose-700">Catatan sebelumnya: {{ $booking->payment->note }}</p>
                                    @endif
                                </div>
                                <div class="space-y-3">
                                    @if ($paymentProofAvailable[$booking->id] ?? false)
                                        <a href="{{ route('payments.proof', $booking->payment) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                            <img src="{{ $booking->payment->proof_url }}" alt="Bukti pembayaran {{ $booking->code }}" class="aspect-video w-full object-contain">
                                            <span class="block px-3 py-2 text-center text-xs font-semibold text-emerald-700">Lihat gambar penuh</span>
                                        </a>
                                        <form method="POST" action="{{ route('owner.payments.decide', $booking) }}" class="space-y-2">
                                            @csrf
                                            <input type="hidden" name="decision" value="verified">
                                            <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Verifikasi &amp; Konfirmasi</button>
                                        </form>
                                    @else
                                        <p role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-xs text-amber-800">Bukti transfer belum tersedia. Tolak pembayaran dengan alasan agar pemain dapat mengirim ulang bukti.</p>
                                    @endif
                                    <form method="POST" action="{{ route('owner.payments.decide', $booking) }}" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <label class="sr-only" for="reject-note-{{ $booking->id }}">Alasan penolakan</label>
                                        <textarea id="reject-note-{{ $booking->id }}" name="note" rows="2" required maxlength="1000" placeholder="Alasan penolakan yang akan dikirim ke pemain" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">{{ old('note') }}</textarea>
                                        <button type="submit" class="w-full rounded-lg bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">Tolak dengan Alasan</button>
                                    </form>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
                                <h2 class="text-sm font-semibold text-slate-900">Tidak ada pembayaran yang menunggu verifikasi.</h2>
                                <p class="mt-1 text-xs text-slate-600">Bukti transfer yang baru diunggah pemain akan ditampilkan di sini.</p>
                            </div>
                        @endforelse
                    </section>
                @elseif ($tab === 'venues')
                    <section class="space-y-5">
                        <header class="border-b border-slate-200 pb-4">
                            <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Kelola Venue &amp; Lapangan</h1>
                            <p class="mt-1 text-sm text-slate-600">Venue baru menunggu persetujuan admin sebelum ditampilkan kepada pemain.</p>
                        </header>

                        <details open class="rounded-xl border border-slate-200 bg-white">
                            <summary class="cursor-pointer px-5 py-4 text-sm font-bold text-slate-900">Daftarkan venue baru</summary>
                            <form method="POST" enctype="multipart/form-data" action="{{ route('owner.venues.store') }}" class="grid gap-4 border-t border-slate-100 p-5 sm:grid-cols-2">
                                @csrf
                                <label class="text-xs font-semibold text-slate-700">Nama venue
                                    <input name="name" value="{{ old('name') }}" required maxlength="120" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                                </label>
                                <label class="text-xs font-semibold text-slate-700">Kota
                                    <input name="city" value="{{ old('city') }}" required maxlength="80" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                                </label>
                                <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Alamat lengkap
                                    <input name="address" value="{{ old('address') }}" required maxlength="255" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                                </label>
                                <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Deskripsi
                                    <textarea name="description" rows="3" maxlength="5000" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">{{ old('description') }}</textarea>
                                </label>
                                <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Fasilitas <span class="font-normal text-slate-500">(pisahkan dengan koma)</span>
                                    <input name="facilities" value="{{ old('facilities') }}" maxlength="1000" placeholder="Parkir luas, ruang ganti, mushola" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                                </label>
                                <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Foto venue <span class="font-normal text-slate-500">(JPG/PNG, maks 2 MB)</span>
                                    <input type="file" name="photo" accept="image/jpeg,image/png" class="mt-1.5 block w-full text-xs font-normal text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-800">
                                </label>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700">Kirim Pendaftaran Venue</button>
                                </div>
                            </form>
                        </details>

                        @forelse ($venues as $venue)
                            <article class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                                    <div class="flex min-w-0 items-center gap-4">
                                        <img src="{{ $venue->photo_url }}" alt="" class="h-16 w-20 shrink-0 rounded-lg border border-slate-200 bg-slate-100 object-cover">
                                        <div>
                                            <p class="text-xs text-slate-500">{{ $venue->city }} · {{ $venue->address }}</p>
                                            <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $venue->name }}</h2>
                                            <p class="mt-1 text-xs font-semibold {{ $venue->status === 'approved' ? 'text-emerald-700' : ($venue->status === 'pending' ? 'text-amber-700' : 'text-rose-700') }}">
                                                {{ ['approved' => 'Disetujui · Aktif', 'pending' => 'Menunggu persetujuan admin', 'rejected' => 'Perlu diperbaiki dan diajukan ulang', 'inactive' => 'Nonaktif'][$venue->status] ?? $venue->status }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <details>
                                    <summary class="cursor-pointer text-xs font-semibold text-emerald-700">Edit informasi venue</summary>
                                    <form method="POST" enctype="multipart/form-data" action="{{ route('owner.venues.update', $venue) }}" class="mt-3 grid gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-2">
                                        @csrf
                                        @method('PUT')
                                        <label class="text-xs font-semibold text-slate-700">Nama
                                            <input name="name" value="{{ old('name', $venue->name) }}" required maxlength="120" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </label>
                                        <label class="text-xs font-semibold text-slate-700">Kota
                                            <input name="city" value="{{ old('city', $venue->city) }}" required maxlength="80" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </label>
                                        <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Alamat
                                            <input name="address" value="{{ old('address', $venue->address) }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </label>
                                        <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Deskripsi
                                            <textarea name="description" rows="2" maxlength="5000" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">{{ old('description', $venue->description) }}</textarea>
                                        </label>
                                        <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Fasilitas <span class="font-normal text-slate-500">(pisahkan dengan koma)</span>
                                            <input name="facilities" value="{{ old('facilities', implode(', ', $venue->facilities ?? [])) }}" maxlength="1000" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </label>
                                        <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Ganti foto <span class="font-normal text-slate-500">(JPG/PNG, maks 2 MB)</span>
                                            <input type="file" name="photo" accept="image/jpeg,image/png" class="mt-1 block w-full text-xs font-normal text-slate-600">
                                        </label>
                                        <button type="submit" class="w-fit rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">Simpan Perubahan</button>
                                    </form>
                                </details>

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <h3 class="text-sm font-bold text-slate-900">Lapangan <span class="font-mono text-xs font-medium text-slate-500">({{ $venue->courts->count() }})</span></h3>
                                    <details>
                                        <summary class="cursor-pointer rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white">Tambah Lapangan</summary>
                                        <form method="POST" action="{{ route('owner.courts.store', $venue) }}" class="mt-3 grid w-[min(34rem,calc(100vw-3rem))] gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2">
                                            @csrf
                                            <label class="text-xs font-semibold text-slate-700">Nama lapangan
                                                <input name="name" required maxlength="80" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                            </label>
                                            <label class="text-xs font-semibold text-slate-700">Olahraga
                                                <select name="sport_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                    <option value="" selected disabled>Pilih olahraga</option>
                                                    @foreach ($sports as $sport)<option value="{{ $sport->id }}">{{ $sport->name }}</option>@endforeach
                                                </select>
                                            </label>
                                            <label class="text-xs font-semibold text-slate-700">Tipe lantai
                                                <input name="floor_type" maxlength="60" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                            </label>
                                            <label class="text-xs font-semibold text-slate-700">Tarif reguler / jam
                                                <input name="price_per_hour" type="number" min="10000" max="10000000" step="5000" value="150000" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                                            </label>
                                            <label class="text-xs font-semibold text-slate-700">Tarif sibuk / jam
                                                <input name="peak_price" type="number" min="10000" max="10000000" step="5000" placeholder="Opsional" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                                            </label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <label class="text-xs font-semibold text-slate-700">Mulai peak
                                                    <input name="peak_start_time" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 font-mono text-xs">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">Selesai peak
                                                    <input name="peak_end_time" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 font-mono text-xs">
                                                </label>
                                            </div>
                                            <input type="hidden" name="is_active" value="0">
                                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                                <input type="checkbox" name="is_active" value="1" checked class="accent-emerald-600"> Lapangan aktif dan dapat dipesan
                                            </label>
                                            <button type="submit" class="w-fit rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Simpan Lapangan</button>
                                        </form>
                                    </details>
                                </div>

                                @if ($venue->courts->isEmpty())
                                    <p class="text-xs text-slate-500">Belum ada lapangan untuk venue ini.</p>
                                @else
                                    <div class="space-y-3">
                                        @foreach ($venue->courts as $court)
                                            <details class="rounded-lg border border-slate-200">
                                                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 px-4 py-3 text-xs">
                                                    <span class="font-semibold text-slate-900">{{ $court->name }} <span class="font-normal text-slate-500">· {{ $court->sport?->name }} · {{ $court->floor_type ?: 'Tipe lantai belum diisi' }}</span></span>
                                                    <span class="font-mono tabular-nums text-slate-600">Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}/jam · <span class="{{ $court->is_active ? 'text-emerald-700' : 'text-slate-500' }}">{{ $court->is_active ? 'Aktif' : 'Nonaktif' }}</span></span>
                                                </summary>
                                                <form method="POST" action="{{ route('owner.courts.update', [$venue, $court]) }}" class="grid gap-3 border-t border-slate-100 bg-slate-50 p-4 sm:grid-cols-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <label class="text-xs font-semibold text-slate-700">Nama lapangan
                                                        <input name="name" value="{{ $court->name }}" required maxlength="80" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                    </label>
                                                    <label class="text-xs font-semibold text-slate-700">Olahraga
                                                        <select name="sport_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                            @foreach ($sports as $sport)<option value="{{ $sport->id }}" @selected($court->sport_id === $sport->id)>{{ $sport->name }}</option>@endforeach
                                                        </select>
                                                    </label>
                                                    <label class="text-xs font-semibold text-slate-700">Tipe lantai
                                                        <input name="floor_type" value="{{ $court->floor_type }}" maxlength="60" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                    </label>
                                                    <label class="text-xs font-semibold text-slate-700">Tarif reguler / jam
                                                        <input name="price_per_hour" type="number" min="10000" max="10000000" step="5000" value="{{ $court->price_per_hour }}" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm">
                                                    </label>
                                                    <label class="text-xs font-semibold text-slate-700">Tarif sibuk / jam
                                                        <input name="peak_price" type="number" min="10000" max="10000000" step="5000" value="{{ $court->peak_price }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm">
                                                    </label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <label class="text-xs font-semibold text-slate-700">Mulai peak
                                                            <input name="peak_start_time" type="time" value="{{ $court->peak_start_time ? substr($court->peak_start_time, 0, 5) : '' }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 font-mono text-xs">
                                                        </label>
                                                        <label class="text-xs font-semibold text-slate-700">Selesai peak
                                                            <input name="peak_end_time" type="time" value="{{ $court->peak_end_time ? substr($court->peak_end_time, 0, 5) : '' }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 font-mono text-xs">
                                                        </label>
                                                    </div>
                                                    <input type="hidden" name="is_active" value="0">
                                                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                                        <input type="checkbox" name="is_active" value="1" @checked($court->is_active) class="accent-emerald-600"> Lapangan aktif dan dapat dipesan
                                                    </label>
                                                    <button type="submit" class="w-fit rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">Simpan Lapangan</button>
                                                </form>
                                            </details>
                                        @endforeach
                                    </div>
                                @endif
                            </article>
                        @empty
                            <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Belum ada venue. Daftarkan venue pertama Anda di atas.</p>
                        @endforelse
                    </section>
                @else
                    <section class="space-y-5">
                        <header class="border-b border-slate-200 pb-4">
                            <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Jam Operasional &amp; Blokir Slot</h1>
                            <p class="mt-1 text-sm text-slate-600">Atur jadwal buka venue dan blokir slot untuk perawatan atau acara internal.</p>
                        </header>

                        @if ($venues->isEmpty())
                            <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Daftarkan venue terlebih dahulu untuk mengatur jam operasional.</p>
                        @else
                            <form method="GET" action="{{ route('owner.dashboard') }}" class="flex flex-wrap items-end gap-3">
                                <input type="hidden" name="tab" value="schedule">
                                <label class="text-xs font-semibold text-slate-700">Venue
                                    <select name="venue_id" onchange="this.form.submit()" class="mt-1 block min-w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        @foreach ($venues as $venue)<option value="{{ $venue->id }}" @selected($selectedVenue?->id === $venue->id)>{{ $venue->name }}</option>@endforeach
                                    </select>
                                </label>
                            </form>

                            @if ($selectedVenue)
                                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                    <div class="border-b border-slate-200 px-5 py-4">
                                        <h2 class="text-sm font-bold text-slate-900">Jam Operasional per Hari</h2>
                                    </div>
                                    <form method="POST" action="{{ route('owner.operating-hours.update', $selectedVenue) }}" class="space-y-4 p-5">
                                        @csrf
                                        @method('PUT')
                                        <div class="space-y-2">
                                            @foreach ($weekOrder as $day)
                                                @php
                                                    $hours = $selectedVenue->operatingHours->firstWhere('day_of_week', $day);
                                                    $openTime = $hours ? substr($hours->open_time, 0, 5) : '07:00';
                                                    $closeTime = $hours ? substr($hours->close_time, 0, 5) : '23:00';
                                                    $isClosed = $hours?->is_closed ?? false;
                                                @endphp
                                                <div class="grid grid-cols-[minmax(5rem,1fr)_minmax(7rem,1fr)_minmax(7rem,1fr)_auto] items-center gap-2 border-b border-slate-100 py-2 last:border-0 sm:gap-4">
                                                    <span class="text-xs font-semibold text-slate-900">{{ $days[$day] }}</span>
                                                    <input type="hidden" name="hours[{{ $day }}][day_of_week]" value="{{ $day }}">
                                                    <label class="text-[11px] text-slate-500">Buka
                                                        <input type="time" name="hours[{{ $day }}][open_time]" value="{{ $openTime }}" step="3600" required class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 font-mono text-xs">
                                                    </label>
                                                    <label class="text-[11px] text-slate-500">Tutup
                                                        <select name="hours[{{ $day }}][close_time]" required class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs">
                                                            @for ($hour = 1; $hour <= 24; $hour++)
                                                                <option value="{{ sprintf('%02d:00', $hour) }}" @selected($closeTime === sprintf('%02d:00', $hour))>{{ sprintf('%02d:00', $hour) }}</option>
                                                            @endfor
                                                        </select>
                                                    </label>
                                                    <label class="flex items-center gap-1.5 pt-4 text-xs text-slate-700">
                                                        <input type="hidden" name="hours[{{ $day }}][is_closed]" value="0">
                                                        <input type="checkbox" name="hours[{{ $day }}][is_closed]" value="1" @checked($isClosed) class="accent-emerald-600">
                                                        Libur
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700">Simpan Jam Operasional</button>
                                    </form>
                                </section>
                            @endif
                        @endif

                        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Blokir Slot Manual</h2>
                                <p class="mt-1 text-xs text-slate-600">Slot yang sudah memiliki pemesanan aktif tidak dapat diblokir.</p>
                            </div>
                            @if ($activeCourtCount === 0)
                                <p class="text-xs text-slate-500">Belum ada lapangan aktif yang dapat dijadwalkan.</p>
                            @else
                                <form method="POST" action="{{ route('owner.slot-blocks.store') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
                                    @csrf
                                    <label class="text-xs font-semibold text-slate-700 xl:col-span-2">Lapangan
                                        <select name="court_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                            @foreach ($venues as $venue)
                                                @foreach ($venue->courts->where('is_active', true) as $court)
                                                    <option value="{{ $court->id }}">{{ $venue->name }} — {{ $court->name }}</option>
                                                @endforeach
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700">Tanggal
                                        <input type="date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date', today()->addDay()->toDateString()) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700">Mulai
                                        <input type="time" name="start_time" min="00:00" max="23:00" step="3600" value="{{ old('start_time', '14:00') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700">Selesai
                                        <input type="text" name="end_time" inputmode="numeric" pattern="(?:[01][0-9]|2[0-3]|24):00" placeholder="16:00 atau 24:00" value="{{ old('end_time', '16:00') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700 sm:col-span-2">Alasan
                                        <input name="reason" value="{{ old('reason') }}" required maxlength="255" placeholder="Perawatan lapangan / acara internal" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </label>
                                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-800">Blokir Slot</button>
                                </form>
                            @endif

                            <div class="border-t border-slate-100 pt-4">
                                <h3 class="text-xs font-semibold text-slate-700">Jadwal yang Diblokir</h3>
                                @forelse ($slotBlocks as $block)
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                                        <div>
                                            <p class="text-xs font-semibold text-slate-900">{{ $block->court?->name }} · <span class="font-mono font-medium">{{ $block->date->locale('id')->translatedFormat('D, j M Y') }} {{ substr((string) $block->start_time, 0, 5) }}–{{ substr((string) $block->end_time, 0, 5) }}</span></p>
                                            <p class="mt-0.5 text-xs text-slate-600">{{ $block->reason }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('owner.slot-blocks.destroy', $block) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">Hapus Blokir</button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="mt-2 text-xs text-slate-500">Belum ada slot yang diblokir manual.</p>
                                @endforelse
                            </div>
                        </section>
                    </section>
                @endif
            </main>
        </div>
    </div>
@endsection

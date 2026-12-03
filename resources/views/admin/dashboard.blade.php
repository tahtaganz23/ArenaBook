@php
    $tabs = [
        'stats' => 'Statistik',
        'venues' => 'Persetujuan Venue',
        'users' => 'Pengguna',
        'sparrings' => 'Moderasi Sparring',
    ];
    $roleLabels = [
        'player' => 'Pemain',
        'owner' => 'Pemilik Venue',
        'admin' => 'Admin',
    ];
    $venueStatusLabels = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'inactive' => 'Nonaktif',
    ];
    $sparringStatusLabels = [
        'open' => 'Terbuka',
        'matched' => 'Sudah mendapat lawan',
        'closed' => 'Ditutup',
        'cancelled' => 'Dibatalkan',
    ];
@endphp
@extends('layouts.app')

@section('title', 'Panel Admin — ArenaBook')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <aside class="rounded-xl border border-slate-200 bg-white p-3">
                <div class="mb-2 border-b border-slate-100 px-3 py-2.5">
                    <p class="text-xs text-slate-500">Administrasi</p>
                    <p class="truncate text-sm font-bold text-slate-900">{{ auth()->user()->name }}</p>
                </div>
                <nav class="flex gap-1 overflow-x-auto lg:block lg:space-y-1" aria-label="Menu panel admin">
                    @foreach ($tabs as $key => $label)
                        <a
                            href="{{ route('admin.dashboard', ['tab' => $key]) }}"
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
                        <p class="font-semibold">Tindakan tidak dapat diproses.</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($tab === 'stats')
                    <section class="space-y-5">
                        <header class="border-b border-slate-200 pb-4">
                            <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Ringkasan Platform</h1>
                            <p class="mt-1 text-sm text-slate-600">Pantau aktivitas ArenaBook dan tindak lanjuti antrean moderasi.</p>
                        </header>

                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Pengguna Terdaftar</h2>
                                <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900">{{ number_format($stats['users']) }}</p>
                            </article>
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Venue Disetujui</h2>
                                <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-emerald-700">{{ number_format($stats['approved_venues']) }}</p>
                                <p class="mt-1 text-xs text-slate-500">dari {{ number_format($stats['venues']) }} venue</p>
                            </article>
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Total Pemesanan</h2>
                                <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900">{{ number_format($stats['bookings']) }}</p>
                            </article>
                            <article class="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 class="text-xs font-medium text-slate-600">Nilai Booking Terkonfirmasi</h2>
                                <p class="mt-2 font-mono text-lg font-bold tabular-nums text-emerald-700">Rp {{ number_format($stats['volume'], 0, ',', '.') }}</p>
                            </article>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <a href="{{ route('admin.dashboard', ['tab' => 'venues']) }}" class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 p-5 hover:bg-amber-100">
                                <span>
                                    <span class="block text-xs font-semibold text-amber-900">Venue menunggu persetujuan</span>
                                    <span class="mt-1 block font-mono text-2xl font-bold tabular-nums text-amber-800">{{ number_format($stats['pending_venues']) }}</span>
                                </span>
                                <span class="text-xs font-semibold text-amber-800">Tinjau antrean</span>
                            </a>
                            <a href="{{ route('admin.dashboard', ['tab' => 'sparrings']) }}" class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-5 hover:bg-slate-50">
                                <span>
                                    <span class="block text-xs font-semibold text-slate-700">Postingan Open Sparring</span>
                                    <span class="mt-1 block font-mono text-2xl font-bold tabular-nums text-slate-900">{{ number_format($stats['sparrings']) }}</span>
                                </span>
                                <span class="text-xs font-semibold text-emerald-700">Buka moderasi</span>
                            </a>
                        </div>

                        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                                <h2 class="text-sm font-bold text-slate-900">Pendaftaran Venue Terbaru</h2>
                                <a href="{{ route('admin.dashboard', ['tab' => 'venues']) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Semua venue</a>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @forelse ($pendingVenues as $venue)
                                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                                        <div>
                                            <p class="text-xs font-semibold text-slate-900">{{ $venue->name }} <span class="font-normal text-slate-500">· {{ $venue->city }}</span></p>
                                            <p class="mt-1 text-xs text-slate-600">{{ $venue->owner?->name }} · {{ $venue->courts_count }} lapangan</p>
                                        </div>
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('admin.venues.status', $venue) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status" value="approved">
                                                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Setujui</button>
                                            </form>
                                            <a href="{{ route('admin.dashboard', ['tab' => 'venues']) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Periksa detail</a>
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-5 py-8 text-center text-xs text-slate-500">Tidak ada pendaftaran venue yang menunggu.</p>
                                @endforelse
                            </div>
                        </section>
                    </section>
                @elseif ($tab === 'venues')
                    <section class="space-y-5">
                        <header class="border-b border-slate-200 pb-4">
                            <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Persetujuan Venue</h1>
                            <p class="mt-1 text-sm text-slate-600">Tinjau data venue sebelum dibuka untuk pemain.</p>
                        </header>
                        <div class="space-y-3">
                            @forelse ($venues as $venue)
                                <article class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-[6rem_minmax(0,1fr)_auto] sm:items-center">
                                    <img src="{{ $venue->photo_url }}" alt="" class="h-20 w-24 rounded-lg border border-slate-200 bg-slate-100 object-cover">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="text-sm font-bold text-slate-900">{{ $venue->name }}</h2>
                                            <span @class([
                                                'rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                                'bg-emerald-50 text-emerald-700' => $venue->status === 'approved',
                                                'bg-amber-50 text-amber-800' => $venue->status === 'pending',
                                                'bg-rose-50 text-rose-700' => $venue->status === 'rejected',
                                                'bg-slate-100 text-slate-600' => $venue->status === 'inactive',
                                            ])>{{ $venueStatusLabels[$venue->status] ?? $venue->status }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-slate-600">{{ $venue->address }}, {{ $venue->city }}</p>
                                        <p class="mt-1 text-xs text-slate-600">Pemilik: {{ $venue->owner?->name }} · {{ $venue->owner?->email }} · {{ $venue->courts_count }} lapangan</p>
                                        @if ($venue->description)
                                            <p class="mt-2 line-clamp-2 text-xs text-slate-500">{{ $venue->description }}</p>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap gap-2 sm:justify-end">
                                        @if ($venue->status !== 'approved')
                                            <form method="POST" action="{{ route('admin.venues.status', $venue) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status" value="approved">
                                                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Setujui</button>
                                            </form>
                                        @endif
                                        @if ($venue->status !== 'rejected')
                                            <form method="POST" action="{{ route('admin.venues.status', $venue) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status" value="rejected">
                                                <button type="submit" class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">Tolak</button>
                                            </form>
                                        @endif
                                    </div>
                                </article>
                            @empty
                                <div class="rounded-xl border border-slate-200 bg-white px-6 py-10 text-center text-sm text-slate-600">Belum ada venue yang terdaftar.</div>
                            @endforelse
                        </div>
                        <div>{{ $venues->links() }}</div>
                    </section>
                @elseif ($tab === 'users')
                    <section class="space-y-5">
                        <header class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-4">
                            <div>
                                <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Kelola Akun Pengguna</h1>
                                <p class="mt-1 text-sm text-slate-600">Admin tidak dapat menonaktifkan akun admin lain atau akunnya sendiri.</p>
                            </div>
                            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2">
                                <input type="hidden" name="tab" value="users">
                                <label class="sr-only" for="user-search">Cari nama, email, atau peran</label>
                                <input id="user-search" name="q" value="{{ $search }}" placeholder="Cari nama, email, peran" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                                <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">Cari</button>
                            </form>
                        </header>
                        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[720px] text-left text-xs">
                                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                                        <tr><th class="px-4 py-3 font-semibold">Nama &amp; Email</th><th class="px-4 py-3 font-semibold">Peran</th><th class="px-4 py-3 font-semibold">Bergabung</th><th class="px-4 py-3 font-semibold">Status</th><th class="px-4 py-3 text-right font-semibold">Tindakan</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($users as $user)
                                            <tr>
                                                <td class="px-4 py-3">
                                                    <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                                    <p class="mt-0.5 text-slate-500">{{ $user->email }}</p>
                                                </td>
                                                <td class="px-4 py-3 text-slate-700">{{ $roleLabels[$user->role] ?? $user->role }}</td>
                                                <td class="px-4 py-3 font-mono tabular-nums text-slate-600">{{ $user->created_at->locale('id')->translatedFormat('j M Y') }}</td>
                                                <td class="px-4 py-3 font-semibold {{ $user->is_active ? 'text-emerald-700' : 'text-rose-700' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    @if (! $user->isAdmin() && $user->id !== auth()->id())
                                                        <form method="POST" action="{{ route('admin.users.status', $user) }}" class="inline-flex items-center gap-2">
                                                            @csrf
                                                            @method('PUT')
                                                            <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                                            <button type="submit" class="rounded-lg px-3 py-1.5 font-semibold {{ $user->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="text-slate-400">{{ $user->id === auth()->id() ? 'Akun Anda' : 'Dilindungi' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Pengguna tidak ditemukan.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                        <div>{{ $users->links() }}</div>
                    </section>
                @else
                    <section class="space-y-5">
                        <header class="border-b border-slate-200 pb-4">
                            <h1 class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">Moderasi Open Sparring</h1>
                            <p class="mt-1 text-sm text-slate-600">Pembatalan akan menutup postingan dan memberi tahu pembuat serta peserta yang diterima.</p>
                        </header>
                        <div class="space-y-3">
                            @forelse ($sparrings as $sparring)
                                <article class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-[minmax(0,1fr)_18rem]">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="text-sm font-bold text-slate-900">{{ $sparring->team_name }}</h2>
                                            <span @class([
                                                'rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                                'bg-emerald-50 text-emerald-700' => $sparring->status === 'open',
                                                'bg-sky-50 text-sky-700' => $sparring->status === 'matched',
                                                'bg-slate-100 text-slate-600' => $sparring->status === 'closed',
                                                'bg-rose-50 text-rose-700' => $sparring->status === 'cancelled',
                                            ])>{{ $sparringStatusLabels[$sparring->status] ?? $sparring->status }}</span>
                                        </div>
                                        <p class="mt-2 text-xs text-slate-600">{{ $sparring->sport?->name }} · {{ ucfirst($sparring->level) }} · {{ $sparring->players_needed }} pemain dibutuhkan</p>
                                        <p class="mt-1 text-xs text-slate-600">Dibuat {{ $sparring->creator?->name }} · Booking {{ $sparring->booking?->code }}</p>
                                        <p class="mt-1 font-mono text-xs tabular-nums text-slate-500">
                                            @if ($sparring->booking)
                                                {{ $sparring->booking->date->locale('id')->translatedFormat('D, j M Y') }} · {{ substr((string) $sparring->booking->start_time, 0, 5) }}–{{ substr((string) $sparring->booking->end_time, 0, 5) }} · {{ $sparring->booking->court?->venue?->city }}
                                            @endif
                                        </p>
                                        @if ($sparring->note)
                                            <p class="mt-2 text-xs text-slate-600">{{ $sparring->note }}</p>
                                        @endif
                                    </div>
                                    @if (in_array($sparring->status, ['open', 'matched'], true))
                                        <form method="POST" action="{{ route('admin.sparrings.cancel', $sparring) }}" class="flex flex-col items-stretch gap-2">
                                            @csrf
                                            <label class="text-xs font-semibold text-slate-700">Alasan moderasi
                                                <textarea name="reason" required maxlength="1000" rows="2" placeholder="Jelaskan alasan pembatalan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100"></textarea>
                                            </label>
                                            <button type="submit" class="rounded-lg bg-rose-600 px-3 py-2 text-xs font-semibold text-white hover:bg-rose-700">Batalkan Postingan</button>
                                        </form>
                                    @else
                                        <p class="self-center text-xs text-slate-500">Tidak ada tindakan untuk status ini.</p>
                                    @endif
                                </article>
                            @empty
                                <div class="rounded-xl border border-slate-200 bg-white px-6 py-10 text-center text-sm text-slate-600">Belum ada postingan Open Sparring.</div>
                            @endforelse
                        </div>
                        <div>{{ $sparrings->links() }}</div>
                    </section>
                @endif
            </main>
        </div>
    </div>
@endsection

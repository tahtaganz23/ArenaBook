@extends('layouts.app')

@section('title', 'Jadwal Open Sparring — ArenaBook')

@section('content')
    @php
        $user = auth()->user();
        $statusMeta = [
            'open' => ['label' => 'Terbuka', 'color' => 'text-emerald-700'],
            'matched' => ['label' => 'Sudah Cocok', 'color' => 'text-sky-700'],
            'closed' => ['label' => 'Selesai / Ditutup', 'color' => 'text-slate-600'],
            'cancelled' => ['label' => 'Dibatalkan', 'color' => 'text-rose-700'],
        ];
    @endphp

    <div
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8"
        x-data="{
            joinModalOpen: false,
            joinTargetId: null,
            joinTargetTeam: '',
            openJoin(id, team) {
                this.joinTargetId = id;
                this.joinTargetTeam = team;
                this.joinModalOpen = true;
            }
        }"
    >
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="font-display text-4xl font-bold text-slate-900 tracking-tight">
                    Jadwal Open Sparring
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Temukan lawan tanding satu lawan satu tim dari pemesanan lapangan yang sudah terkonfirmasi.
                </p>
            </div>
            @if ($user && $user->isPlayer() && Route::has('player.workspace'))
                <a
                    href="{{ route('player.workspace') }}"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors whitespace-nowrap shrink-0"
                >
                    Buat Sparring dari Booking Terkonfirmasi
                </a>
            @endif
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('sparrings.index') }}" class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
            <input type="hidden" name="status" value="{{ $status }}" />

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-lg overflow-x-auto">
                    @foreach ([
                        'open' => 'Terbuka',
                        'matched' => 'Sudah Cocok',
                        'closed' => 'Selesai',
                        'all' => 'Semua Status',
                    ] as $key => $label)
                        <a
                            href="{{ route('sparrings.index', array_merge(request()->except('page'), ['status' => $key])) }}"
                            class="px-3 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap {{ $status === $key ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                @if ($user && $user->isPlayer())
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input
                            type="checkbox"
                            name="recommended"
                            value="1"
                            @checked($recommended)
                            onchange="this.form.submit()"
                            class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-600"
                        />
                        <span>Rekomendasi Sesuai Profil ({{ $favSportName ?? 'Favorit' }})</span>
                    </label>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 pt-2 border-t border-slate-100 items-end">
                <div>
                    <label for="spr-sport" class="block text-xs font-semibold text-slate-700 mb-1">
                        Cabang Olahraga
                    </label>
                    <select id="spr-sport" name="sport" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                        <option value="all" @selected($sport === 'all')>Semua Olahraga</option>
                        @foreach ($sports as $sp)
                            <option value="{{ $sp->slug }}" @selected($sport === $sp->slug)>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="spr-level" class="block text-xs font-semibold text-slate-700 mb-1">
                        Level Permainan
                    </label>
                    <select id="spr-level" name="level" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                        <option value="all" @selected($level === 'all')>Semua Level</option>
                        <option value="pemula" @selected($level === 'pemula')>Pemula</option>
                        <option value="menengah" @selected($level === 'menengah')>Menengah</option>
                        <option value="mahir" @selected($level === 'mahir')>Mahir</option>
                    </select>
                </div>
                <div>
                    <label for="spr-city" class="block text-xs font-semibold text-slate-700 mb-1">
                        Kota
                    </label>
                    <select id="spr-city" name="city" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                        <option value="all" @selected($city === 'all')>Semua Kota</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c }}" @selected($city === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <button
                    type="submit"
                    class="w-full py-2.5 px-4 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer"
                >
                    Terapkan Filter
                </button>
            </div>
        </form>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        @endif

        {{-- Sparring Cards --}}
        @if ($sparrings->isEmpty())
            <div class="bg-white border border-slate-200 rounded-xl p-12 text-center space-y-2">
                <p class="text-base font-semibold text-slate-900">
                    Belum ada jadwal sparring yang sesuai filter.
                </p>
                <p class="text-sm text-slate-600">
                    Ubah filter status atau cabang olahraga untuk melihat tantangan lain.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($sparrings as $spr)
                    @php
                        $booking = $spr->booking;
                        $court = $booking?->court;
                        $venue = $court?->venue;
                        $teamTitle = $spr->team_name ?: ('Tim ' . ($spr->creator?->name ?? 'ArenaBook'));
                        $meta = $statusMeta[$spr->status] ?? ['label' => ucfirst($spr->status), 'color' => 'text-slate-600'];
                        $myRequest = $user ? $spr->requests->firstWhere('user_id', $user->id) : null;
                        $isCreator = $user && $user->id === $spr->creator_id;
                        $pendingCount = $spr->requests->where('status', 'pending')->count();
                    @endphp
                    <article class="bg-white border border-slate-200 rounded-xl p-6 flex flex-col justify-between gap-5">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-500">
                                    {{ $spr->sport?->name }} &middot; {{ ucfirst($spr->level) }}
                                </span>
                                <span class="font-semibold {{ $meta['color'] }}">
                                    {{ $meta['label'] }}
                                </span>
                            </div>

                            <h2 class="text-lg font-bold text-slate-900">
                                {{ $teamTitle }}
                            </h2>

                            <p class="text-xs text-slate-600 leading-relaxed">
                                {{ $spr->note ?: 'Siap bertanding secara sportif.' }}
                            </p>

                            @if ($spr->match_score)
                                <p class="text-xs font-mono font-semibold text-slate-800 pt-1">
                                    Skor Akhir: {{ $spr->match_score }} &middot; Sportivitas: {{ $spr->sportsmanship_rating ?? 5 }}/5
                                </p>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-slate-100 space-y-2.5 text-xs">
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
                            <div class="flex items-center gap-2 text-slate-600">
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                <span class="truncate">
                                    {{ $venue?->name }} — {{ $court?->name }} ({{ $venue?->city }})
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-slate-600">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                    <span>{{ $spr->players_needed }} pemain/tim</span>
                                </span>
                                <span class="font-mono font-semibold text-slate-900">
                                    {{ $spr->cost_share ? 'Patungan Rp ' . number_format($spr->cost_share, 0, ',', '.') : 'Ditanggung Pembuat' }}
                                </span>
                            </div>

                            <div class="pt-2">
                                @if ($spr->status !== 'open')
                                    <p class="text-center py-2 px-3 text-xs font-medium text-slate-500 bg-slate-50 rounded-lg">
                                        Jadwal sparring sudah {{ strtolower($meta['label']) }}
                                    </p>
                                @elseif ($isCreator)
                                    <a
                                        href="{{ Route::has('player.workspace') ? route('player.workspace', ['tab' => 'sparrings']) : '#' }}"
                                        class="block text-center w-full py-2 px-3 text-xs font-semibold text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors"
                                    >
                                        Kelola Permintaan Masuk ({{ $pendingCount }})
                                    </a>
                                @elseif ($myRequest)
                                    <div class="w-full py-2 px-3 text-center text-xs font-semibold text-sky-800 bg-sky-50 rounded-lg">
                                        Pengajuan Anda ({{ $myRequest->team_name }}):
                                        {{ $myRequest->status === 'pending' ? 'Menunggu Respons' : ($myRequest->status === 'accepted' ? 'Diterima' : 'Ditolak') }}
                                    </div>
                                @elseif (! $user)
                                    <button
                                        type="button"
                                        @click="authModalOpen = true; authTab = 'login'"
                                        class="w-full py-2.5 px-3 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors cursor-pointer"
                                    >
                                        Ajukan Bergabung sebagai Lawan
                                    </button>
                                @elseif ($user->isPlayer())
                                    <button
                                        type="button"
                                        @click="openJoin({{ $spr->id }}, @js($teamTitle))"
                                        class="w-full py-2.5 px-3 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors cursor-pointer"
                                    >
                                        Ajukan Bergabung sebagai Lawan
                                    </button>
                                @else
                                    <p class="text-center py-2 px-3 text-xs font-medium text-slate-500 bg-slate-50 rounded-lg">
                                        Hanya akun Pemain yang dapat bergabung
                                    </p>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($sparrings->hasPages())
                <div class="pt-4 border-t border-slate-200">
                    {{ $sparrings->links() }}
                </div>
            @endif
        @endif

        {{-- Join Request Modal (FR-24) --}}
        <div
            x-show="joinModalOpen"
            x-cloak
            @keydown.escape.window="joinModalOpen = false"
            class="fixed inset-0 z-50 bg-slate-950/50 flex items-center justify-center p-4 no-print"
            role="dialog"
            aria-modal="true"
        >
            <div @click.outside="joinModalOpen = false" class="bg-white border border-slate-200 rounded-xl w-full max-w-md overflow-hidden shadow-xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                    <h3 class="text-base font-bold text-slate-900">
                        Ajukan Tantangan ke <span x-text="joinTargetTeam"></span>
                    </h3>
                    <button
                        type="button"
                        @click="joinModalOpen = false"
                        class="p-1.5 text-slate-500 hover:text-slate-900 rounded-lg cursor-pointer"
                        aria-label="Tutup dialog"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    method="POST"
                    :action="`{{ url('/sparrings') }}/${joinTargetId}/requests`"
                    class="p-6 space-y-4"
                >
                    @csrf
                    <div>
                        <label for="join-team-name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Tim Anda
                        </label>
                        <input
                            id="join-team-name"
                            type="text"
                            name="team_name"
                            required
                            placeholder="Contoh: Kemang Futsal Squad"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label for="join-message" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Pesan Singkat untuk Kapten Lawan
                        </label>
                        <textarea
                            id="join-message"
                            name="message"
                            required
                            rows="3"
                            placeholder="Cantumkan jumlah pemain, kesanggupan patungan, atau warna jersey..."
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        ></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="joinModalOpen = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer"
                        >
                            Kirim Permintaan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

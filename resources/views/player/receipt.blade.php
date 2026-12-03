@php
    $statusLabels = [
        'confirmed' => 'Terkonfirmasi',
        'completed' => 'Selesai',
    ];
    $court = $booking->court;
    $venue = $court?->venue;
    $start = substr((string) $booking->start_time, 0, 5);
    $end = substr((string) $booking->end_time, 0, 5);
@endphp
@extends('layouts.app')

@section('title', 'Bukti Booking '.$booking->code.' — ArenaBook')

@section('content')
    <div class="max-w-md mx-auto px-4 sm:px-6 py-10">
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 no-print">
                <h1 class="text-base font-bold text-slate-900">Bukti Pemesanan Resmi</h1>
                <a href="{{ route('player.workspace') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                    Kembali
                </a>
            </div>
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                    <div>
                        <p class="font-display text-2xl font-bold text-slate-900">ArenaBook</p>
                        <p class="text-xs text-slate-500">Bukti Reservasi Lapangan</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] text-slate-500">Kode Booking</p>
                        <p class="font-mono text-lg font-bold text-emerald-700">{{ $booking->code }}</p>
                    </div>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Pemesan</span>
                        <span class="font-semibold text-slate-900">{{ $booking->user?->name }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Venue</span>
                        <span class="font-semibold text-slate-900">{{ $venue?->name }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Lapangan</span>
                        <span class="font-semibold text-slate-900">{{ $court?->name }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Tanggal &amp; Jam</span>
                        <span class="font-mono font-semibold text-slate-900">
                            {{ $booking->date->locale('id')->translatedFormat('D, j M Y') }}
                            · {{ $start }} – {{ $end }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Status</span>
                        <span class="font-semibold text-emerald-700">{{ $statusLabels[$booking->status] ?? $booking->status }}</span>
                    </div>
                    <div class="flex justify-between pt-3 border-t border-slate-200 text-sm">
                        <span class="font-semibold text-slate-700">Total Dibayar</span>
                        <span class="font-mono font-bold tabular-nums text-slate-900">
                            Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 no-print">
                    <button
                        type="button"
                        x-on:click="window.print()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg cursor-pointer"
                    >
                        Cetak / Unduh PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

import { Head, Link, router } from '@inertiajs/react';
import { CalendarDays, MapPin, Swords } from 'lucide-react';
import PlayerLayout from '../../layouts/PlayerLayout';
import { AuthProps } from '../../types';

interface BookingItem {
    id: number;
    code: string;
    date: string;
    start_time: string;
    end_time: string;
    total_price: number;
    status: string;
    expires_at: string | null;
    court: { name: string | null; venue_name: string | null; sport: string | null };
    can_cancel: boolean;
    can_review: boolean;
    can_create_sparring: boolean;
    payment_status: string | null;
}

interface Props extends AuthProps {
    status: string;
    tab: 'bookings' | 'sparrings';
    bookingCount: number;
    bookings: BookingItem[];
    createdSparrings: Array<{
        id: number;
        status: string;
        level: string;
        players_needed: number;
        team_name: string;
        sport: string | null;
        venue_name: string | null;
        court_name: string | null;
        request_count: number;
    }>;
    outgoingRequests: Array<{
        id: number;
        status: string;
        team_name: string;
        sparring_status: string;
        sport: string | null;
        venue_name: string | null;
    }>;
}

const currency = (value: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);

const statusLabel: Record<string, string> = {
    pending: 'Menunggu bayar',
    paid: 'Menunggu verifikasi',
    confirmed: 'Terkonfirmasi',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
    expired: 'Kedaluwarsa',
    open: 'Terbuka',
    matched: 'Berpasangan',
    closed: 'Selesai',
};

export default function PlayerWorkspace({ status, tab, bookingCount, bookings, createdSparrings, outgoingRequests }: Props) {
    const changeFilter = (nextStatus: string) => {
        router.get('/player/workspace', { tab: 'bookings', status: nextStatus }, { preserveState: true, preserveScroll: true });
    };

    const changeTab = (nextTab: 'bookings' | 'sparrings') => {
        router.get('/player/workspace', { tab: nextTab, status }, { preserveState: true, preserveScroll: true });
    };

    const cancelBooking = (code: string) => {
        if (!window.confirm('Batalkan pemesanan ini? Slot akan dilepaskan kembali.')) return;
        router.post(`/bookings/${code}/cancel`, {}, { preserveScroll: true });
    };

    return (
        <PlayerLayout>
            <Head title="Workspace Pemain" />

            <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p className="text-xs font-extrabold uppercase tracking-[0.16em] text-[#16734c]">Area pemain</p>
                    <h1 className="mt-2 font-[Manrope] text-3xl font-extrabold tracking-tight">Workspace saya</h1>
                </div>
                <Link href="/venues" className="rounded-xl bg-[#17211b] px-4 py-3 text-sm font-bold text-white hover:bg-[#16734c]">
                    Pesan lapangan
                </Link>
            </div>

            <div className="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                {[
                    ['Pemesanan', bookingCount],
                    ['Terkonfirmasi', bookings.filter((booking) => booking.status === 'confirmed').length],
                    ['Sparring dibuat', createdSparrings.length],
                    ['Permintaan keluar', outgoingRequests.length],
                ].map(([label, value]) => (
                    <div key={String(label)} className="rounded-2xl border border-[#dfe6e1] bg-white p-4">
                        <p className="text-xs font-bold text-[#657269]">{label}</p>
                        <p className="mt-2 font-[Manrope] text-2xl font-extrabold">{value}</p>
                    </div>
                ))}
            </div>

            <div className="mt-6 flex gap-2 border-b border-[#dfe6e1]">
                <button type="button" onClick={() => changeTab('bookings')} className={`border-b-2 px-3 py-3 text-sm font-bold ${tab === 'bookings' ? 'border-[#16734c] text-[#16734c]' : 'border-transparent text-[#657269]'}`}>
                    Pemesanan
                </button>
                <button type="button" onClick={() => changeTab('sparrings')} className={`border-b-2 px-3 py-3 text-sm font-bold ${tab === 'sparrings' ? 'border-[#16734c] text-[#16734c]' : 'border-transparent text-[#657269]'}`}>
                    Sparring
                </button>
            </div>

            {tab === 'bookings' ? (
                <>
                    <div className="mt-5 flex gap-2 overflow-x-auto">
                        {[
                            ['all', 'Semua'],
                            ['pending', 'Menunggu bayar'],
                            ['paid', 'Menunggu verifikasi'],
                            ['confirmed', 'Terkonfirmasi'],
                            ['completed', 'Selesai'],
                            ['cancelled', 'Dibatalkan'],
                        ].map(([value, label]) => (
                            <button key={value} type="button" onClick={() => changeFilter(value)} className={`shrink-0 rounded-full px-3.5 py-2 text-xs font-bold ${status === value ? 'bg-[#16734c] text-white' : 'bg-white text-[#657269] border border-[#dfe6e1]'}`}>
                                {label}
                            </button>
                        ))}
                    </div>

                    <div className="mt-5 space-y-3">
                        {bookings.length === 0 ? (
                            <div className="rounded-2xl border border-dashed border-[#ccd6cf] bg-white px-5 py-12 text-center">
                                <CalendarDays className="mx-auto size-7 text-[#89968e]" />
                                <h2 className="mt-3 font-[Manrope] text-lg font-extrabold">Belum ada pemesanan</h2>
                                <p className="mt-1 text-sm text-[#657269]">Cari lapangan dan pilih slot yang tersedia.</p>
                            </div>
                        ) : bookings.map((booking) => (
                            <article key={booking.id} className="rounded-2xl border border-[#dfe6e1] bg-white p-5">
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="rounded-full bg-[#edf2ef] px-2.5 py-1 text-[11px] font-extrabold text-[#536159]">{booking.code}</span>
                                            <span className="text-xs font-bold text-[#16734c]">{statusLabel[booking.status] ?? booking.status}</span>
                                        </div>
                                        <h2 className="mt-3 font-[Manrope] text-lg font-extrabold">{booking.court.venue_name}</h2>
                                        <p className="mt-1 text-sm text-[#657269]">{booking.court.name} · {booking.court.sport}</p>
                                        <p className="mt-2 flex items-center gap-2 text-sm font-bold">
                                            <CalendarDays className="size-4 text-[#89968e]" />
                                            {booking.date} · {booking.start_time}–{booking.end_time}
                                        </p>
                                    </div>
                                    <p className="shrink-0 font-[Manrope] text-lg font-extrabold">{currency(booking.total_price)}</p>
                                </div>

                                <div className="mt-4 flex flex-wrap gap-2 border-t border-[#edf1ee] pt-4">
                                    {booking.status === 'pending' && (
                                        <Link href={`/venues`} className="rounded-xl bg-[#17211b] px-3.5 py-2.5 text-xs font-bold text-white">
                                            Unggah pembayaran
                                        </Link>
                                    )}
                                    {booking.can_cancel && (
                                        <button type="button" onClick={() => cancelBooking(booking.code)} className="rounded-xl border border-red-200 px-3.5 py-2.5 text-xs font-bold text-red-700 hover:bg-red-50">
                                            Batalkan
                                        </button>
                                    )}
                                    {booking.can_create_sparring && (
                                        <button type="button" onClick={() => window.alert('Form buat sparring akan mengikuti route /sparrings.')} className="rounded-xl border border-[#dfe6e1] px-3.5 py-2.5 text-xs font-bold">
                                            Buat sparring
                                        </button>
                                    )}
                                </div>
                            </article>
                        ))}
                    </div>
                </>
            ) : (
                <div className="mt-5 space-y-3">
                    {createdSparrings.length === 0 && outgoingRequests.length === 0 ? (
                        <div className="rounded-2xl border border-dashed border-[#ccd6cf] bg-white px-5 py-12 text-center">
                            <Swords className="mx-auto size-7 text-[#89968e]" />
                            <h2 className="mt-3 font-[Manrope] text-lg font-extrabold">Belum ada sparring</h2>
                            <p className="mt-1 text-sm text-[#657269]">Buat dari pemesanan yang sudah terkonfirmasi.</p>
                        </div>
                    ) : (
                        <>
                            {createdSparrings.map((sparring) => (
                                <article key={sparring.id} className="rounded-2xl border border-[#dfe6e1] bg-white p-5">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <span className="text-xs font-bold text-[#16734c]">{statusLabel[sparring.status] ?? sparring.status}</span>
                                            <h2 className="mt-2 font-[Manrope] text-lg font-extrabold">{sparring.team_name}</h2>
                                            <p className="mt-1 flex items-center gap-1.5 text-sm text-[#657269]"><MapPin className="size-4" /> {sparring.venue_name} · {sparring.court_name}</p>
                                        </div>
                                        <span className="rounded-full bg-[#edf2ef] px-3 py-1.5 text-xs font-bold">{sparring.request_count} permintaan</span>
                                    </div>
                                </article>
                            ))}
                            {outgoingRequests.map((request) => (
                                <article key={request.id} className="rounded-2xl border border-[#dfe6e1] bg-white p-5">
                                    <span className="text-xs font-bold text-[#16734c]">{statusLabel[request.status] ?? request.status}</span>
                                    <h2 className="mt-2 font-[Manrope] text-lg font-extrabold">{request.team_name}</h2>
                                    <p className="mt-1 text-sm text-[#657269]">{request.sport} · {request.venue_name}</p>
                                </article>
                            ))}
                        </>
                    )}
                </div>
            )}
        </PlayerLayout>
    );
}

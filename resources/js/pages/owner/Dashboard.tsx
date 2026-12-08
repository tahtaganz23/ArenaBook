import { Head, router, useForm } from '@inertiajs/react';
import { Building2, CalendarDays, Check, Clock3, MapPin, Pencil, Plus, Trash2, TrendingUp, Wallet, X } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import { route } from 'ziggy-js';
import { toast, Toaster } from 'sonner';
import OwnerLayout from '../../layouts/OwnerLayout';
import { AuthProps } from '../../types';

interface Court {
    id: number;
    name: string;
    sport_id: number;
    sport: string | null;
    floor_type: string | null;
    price_per_hour: number;
    peak_price: number | null;
    peak_start_time: string | null;
    peak_end_time: string | null;
    is_active: boolean;
    booking_count: number;
    revenue: number;
}

interface Venue {
    id: number;
    name: string;
    slug: string;
    address: string;
    city: string;
    description: string | null;
    facilities: string[];
    photo_url: string;
    status: string;
    booking_count: number;
    operating_hours: OperatingHour[];
    courts: Court[];
}

interface OperatingHour {
    day_of_week: number;
    open_time: string;
    close_time: string;
    is_closed: boolean;
}

interface Props extends AuthProps {
    tab: 'overview' | 'payments' | 'venues' | 'schedule';
    period: 'today' | 'week' | 'month';
    metrics: {
        booking_count: number;
        revenue: number;
        occupancy_rate: number;
        capacity_hours: number;
        active_courts: number;
        pending_payments: number;
    };
    dailyRevenue: Array<{ date: string; label: string; revenue: number }>;
    venues: Venue[];
    sports: Array<{ id: number; name: string }>;
    payments: Array<{
        id: number;
        code: string;
        date: string;
        start_time: string;
        end_time: string;
        total_price: number;
        player: { name: string | null; phone: string | null };
        court: string | null;
        venue: string | null;
        proof_url: string | null;
        note: string | null;
    }>;
    recentBookings: Array<{
        code: string;
        player: string | null;
        court: string | null;
        venue: string | null;
        date: string;
        start_time: string;
        end_time: string;
        status: string;
        total_price: number;
    }>;
    courtPerformance: Array<{
        id: number;
        name: string;
        venue: string;
        sport: string | null;
        price_per_hour: number;
        booking_count: number;
        revenue: number;
    }>;
    slotBlocks: Array<{
        id: number;
        court_id: number;
        court: string | null;
        date: string;
        start_time: string;
        end_time: string;
        reason: string;
    }>;
    selectedVenueId: number | null;
}

const dayLabels = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const weekDays = [1, 2, 3, 4, 5, 6, 0];
const currency = (value: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
const localDate = (daysFromToday = 0) => {
    const date = new Date();
    date.setDate(date.getDate() + daysFromToday);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
};

const statusNames: Record<string, string> = {
    pending: 'Menunggu bayar',
    paid: 'Menunggu verifikasi',
    confirmed: 'Terkonfirmasi',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
    expired: 'Kedaluwarsa',
};

function Field({ label, error, className = '', ...props }: {
    label: string;
    error?: string;
    className?: string;
} & React.InputHTMLAttributes<HTMLInputElement>) {
    return (
        <label className={`block ${className}`}>
            <span className="mb-1.5 block text-xs font-bold text-[#536159]">{label}</span>
            <input {...props} className="h-10 w-full rounded-xl border border-[#dfe6e1] bg-white px-3 text-sm outline-none focus:border-[#25885d]" />
            {error && <span className="mt-1.5 block text-xs font-semibold text-red-700">{error}</span>}
        </label>
    );
}

function CreateVenueForm() {
    const form = useForm({
        name: '',
        city: '',
        address: '',
        description: '',
        facilities: '',
        photo: null as File | null,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('owner.venues.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <details className="group rounded-2xl border border-[#dfe6e1] bg-white">
            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 p-5 [&::-webkit-details-marker]:hidden">
                <span>
                    <span className="block font-[Manrope] text-base font-extrabold">Daftarkan venue baru</span>
                    <span className="mt-1 block text-xs text-[#657269]">Venue baru akan ditinjau admin sebelum tampil ke publik.</span>
                </span>
                <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-[#17211b] text-white"><Plus className="size-4" /></span>
            </summary>
            <form onSubmit={submit} className="grid gap-4 border-t border-[#edf1ee] p-5 md:grid-cols-2">
                <Field label="Nama venue" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} error={form.errors.name} required maxLength={120} />
                <Field label="Kota" value={form.data.city} onChange={(event) => form.setData('city', event.target.value)} error={form.errors.city} required maxLength={80} />
                <Field label="Alamat lengkap" className="md:col-span-2" value={form.data.address} onChange={(event) => form.setData('address', event.target.value)} error={form.errors.address} required maxLength={255} />
                <label className="block md:col-span-2">
                    <span className="mb-1.5 block text-xs font-bold text-[#536159]">Deskripsi</span>
                    <textarea value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} rows={3} maxLength={5000} className="w-full rounded-xl border border-[#dfe6e1] px-3 py-2 text-sm outline-none focus:border-[#25885d]" />
                    {form.errors.description && <span className="mt-1 block text-xs text-red-700">{form.errors.description}</span>}
                </label>
                <Field label="Fasilitas (pisahkan dengan koma)" className="md:col-span-2" value={form.data.facilities} onChange={(event) => form.setData('facilities', event.target.value)} error={form.errors.facilities} maxLength={1000} placeholder="Parkir luas, ruang ganti, mushola" />
                <label className="block md:col-span-2">
                    <span className="mb-1.5 block text-xs font-bold text-[#536159]">Foto venue · JPG/PNG, maksimal 2 MB</span>
                    <input type="file" accept="image/jpeg,image/png" onChange={(event) => form.setData('photo', event.target.files?.[0] ?? null)} className="block w-full text-sm text-[#657269] file:mr-3 file:rounded-lg file:border-0 file:bg-[#edf2ef] file:px-3 file:py-2 file:text-xs file:font-bold" />
                    {form.errors.photo && <span className="mt-1 block text-xs text-red-700">{form.errors.photo}</span>}
                </label>
                <button disabled={form.processing} className="h-11 w-fit rounded-xl bg-[#16734c] px-5 text-sm font-bold text-white hover:bg-[#145b40] disabled:opacity-50">
                    {form.processing ? 'Mengirim…' : 'Kirim pendaftaran'}
                </button>
            </form>
        </details>
    );
}

function VenueDetailsForm({ venue }: { venue: Venue }) {
    const form = useForm({
        name: venue.name,
        city: venue.city,
        address: venue.address,
        description: venue.description ?? '',
        facilities: venue.facilities.join(', '),
        photo: null as File | null,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, _method: 'put' }));
        form.post(route('owner.venues.update', venue.slug), { forceFormData: true, preserveScroll: true });
    };

    return (
        <details className="mt-4 rounded-xl border border-[#e7ede8]">
            <summary className="cursor-pointer px-4 py-3 text-sm font-bold text-[#16734c]">Edit informasi venue</summary>
            <form onSubmit={submit} className="grid gap-3 border-t border-[#edf1ee] bg-[#f9fbfa] p-4 md:grid-cols-2">
                <Field label="Nama venue" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} error={form.errors.name} required maxLength={120} />
                <Field label="Kota" value={form.data.city} onChange={(event) => form.setData('city', event.target.value)} error={form.errors.city} required maxLength={80} />
                <Field label="Alamat" className="md:col-span-2" value={form.data.address} onChange={(event) => form.setData('address', event.target.value)} error={form.errors.address} required maxLength={255} />
                <label className="block md:col-span-2">
                    <span className="mb-1.5 block text-xs font-bold text-[#536159]">Deskripsi</span>
                    <textarea value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} rows={2} className="w-full rounded-xl border border-[#dfe6e1] p-3 text-sm" maxLength={5000} />
                    {form.errors.description && <span className="mt-1 block text-xs text-red-700">{form.errors.description}</span>}
                </label>
                <Field label="Fasilitas (pisahkan dengan koma)" className="md:col-span-2" value={form.data.facilities} onChange={(event) => form.setData('facilities', event.target.value)} error={form.errors.facilities} maxLength={1000} />
                <label className="block md:col-span-2">
                    <span className="mb-1.5 block text-xs font-bold text-[#536159]">Ganti foto · JPG/PNG, maksimal 2 MB</span>
                    <input type="file" accept="image/jpeg,image/png" onChange={(event) => form.setData('photo', event.target.files?.[0] ?? null)} className="block w-full text-sm" />
                    {form.errors.photo && <span className="mt-1 block text-xs text-red-700">{form.errors.photo}</span>}
                </label>
                <button disabled={form.processing} className="h-10 w-fit rounded-xl bg-[#17211b] px-4 text-xs font-bold text-white disabled:opacity-50">Simpan perubahan</button>
            </form>
        </details>
    );
}

function CourtForm({ venue, court, sports, onDone }: {
    venue: Venue;
    court?: Court;
    sports: Props['sports'];
    onDone: () => void;
}) {
    const form = useForm({
        name: court?.name ?? '',
        sport_id: court?.sport_id ?? '',
        floor_type: court?.floor_type ?? '',
        price_per_hour: court?.price_per_hour ?? 150000,
        peak_price: court?.peak_price ?? '',
        peak_start_time: court?.peak_start_time ?? '',
        peak_end_time: court?.peak_end_time ?? '',
        is_active: court?.is_active ?? true,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };
        if (court) {
            form.put(route('owner.courts.update', [venue.slug, court.id]), options);
        } else {
            form.post(route('owner.courts.store', venue.slug), options);
        }
    };

    return (
        <form onSubmit={submit} className="grid gap-3 border-t border-[#edf1ee] bg-[#f9fbfa] p-4 sm:grid-cols-2">
            <Field label="Nama lapangan" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} error={form.errors.name} required maxLength={80} />
            <label className="block">
                <span className="mb-1.5 block text-xs font-bold text-[#536159]">Olahraga</span>
                <select value={form.data.sport_id} onChange={(event) => form.setData('sport_id', Number(event.target.value))} required className="h-10 w-full rounded-xl border border-[#dfe6e1] bg-white px-3 text-sm">
                    <option value="">Pilih olahraga</option>
                    {sports.map((sport) => <option key={sport.id} value={sport.id}>{sport.name}</option>)}
                </select>
                {form.errors.sport_id && <span className="mt-1 block text-xs text-red-700">{form.errors.sport_id}</span>}
            </label>
            <Field label="Tipe lantai" value={form.data.floor_type} onChange={(event) => form.setData('floor_type', event.target.value)} error={form.errors.floor_type} maxLength={60} />
            <Field label="Tarif reguler / jam" type="number" min={10000} max={10000000} step={5000} value={form.data.price_per_hour} onChange={(event) => form.setData('price_per_hour', Number(event.target.value))} error={form.errors.price_per_hour} required />
            <Field label="Tarif sibuk / jam" type="number" min={10000} max={10000000} step={5000} value={form.data.peak_price} onChange={(event) => form.setData('peak_price', event.target.value ? Number(event.target.value) : '')} error={form.errors.peak_price} />
            <div className="grid grid-cols-2 gap-3">
                <Field label="Mulai peak" type="time" value={form.data.peak_start_time} onChange={(event) => form.setData('peak_start_time', event.target.value)} error={form.errors.peak_start_time} />
                <Field label="Selesai peak" type="time" value={form.data.peak_end_time} onChange={(event) => form.setData('peak_end_time', event.target.value)} error={form.errors.peak_end_time} />
            </div>
            <label className="flex items-center gap-2 self-end pb-2 text-xs font-bold text-[#536159]">
                <input type="checkbox" checked={form.data.is_active} onChange={(event) => form.setData('is_active', event.target.checked)} className="size-4 accent-[#16734c]" />
                Lapangan aktif dan dapat dipesan
            </label>
            <button disabled={form.processing} className="h-10 w-fit rounded-xl bg-[#16734c] px-4 text-xs font-bold text-white disabled:opacity-50">
                {form.processing ? 'Menyimpan…' : court ? 'Simpan lapangan' : 'Tambah lapangan'}
            </button>
        </form>
    );
}

function VenueCard({ venue, sports }: { venue: Venue; sports: Props['sports'] }) {
    const [addCourtOpen, setAddCourtOpen] = useState(false);
    const [editingCourtId, setEditingCourtId] = useState<number | null>(null);
    const status = venue.status === 'approved'
        ? { label: 'Disetujui · Aktif', classes: 'bg-[#eaf5ee] text-[#16734c]' }
        : venue.status === 'pending'
            ? { label: 'Menunggu persetujuan', classes: 'bg-amber-50 text-amber-800' }
            : { label: venue.status === 'rejected' ? 'Perlu diperbaiki' : 'Nonaktif', classes: 'bg-rose-50 text-rose-800' };

    return (
        <article className="rounded-2xl border border-[#dfe6e1] bg-white p-4 sm:p-5">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-start">
                <img src={venue.photo_url} alt="" className="h-36 w-full rounded-xl bg-[#edf2ef] object-cover sm:h-20 sm:w-28" />
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="font-[Manrope] text-lg font-extrabold">{venue.name}</h2>
                        <span className={`rounded-full px-2.5 py-1 text-[10px] font-extrabold ${status.classes}`}>{status.label}</span>
                    </div>
                    <p className="mt-1 flex items-start gap-1.5 text-xs leading-5 text-[#657269]">
                        <MapPin className="mt-0.5 size-3.5 shrink-0" /> {venue.city} · {venue.address}
                    </p>
                    <p className="mt-2 text-xs text-[#89968e]">{venue.booking_count} pemesanan · {venue.courts.length} lapangan</p>
                </div>
            </div>

            <VenueDetailsForm venue={venue} />

            <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
                <h3 className="font-[Manrope] text-sm font-extrabold">Lapangan <span className="text-[#89968e]">({venue.courts.length})</span></h3>
                <button type="button" onClick={() => setAddCourtOpen((value) => !value)} className="flex h-9 items-center gap-2 rounded-xl bg-[#17211b] px-3.5 text-xs font-bold text-white">
                    {addCourtOpen ? <X className="size-3.5" /> : <Plus className="size-3.5" />}
                    {addCourtOpen ? 'Tutup' : 'Tambah lapangan'}
                </button>
            </div>

            {addCourtOpen && <div className="mt-3 overflow-hidden rounded-xl border border-[#dfe6e1]"><CourtForm venue={venue} sports={sports} onDone={() => setAddCourtOpen(false)} /></div>}

            {venue.courts.length === 0 ? (
                <p className="mt-3 rounded-xl bg-[#f4f7f5] p-4 text-sm text-[#657269]">Belum ada lapangan untuk venue ini.</p>
            ) : (
                <div className="mt-3 space-y-2">
                    {venue.courts.map((court) => (
                        <div key={court.id} className="overflow-hidden rounded-xl border border-[#e7ede8]">
                            <div className="flex flex-wrap items-center justify-between gap-3 p-3.5">
                                <div>
                                    <p className="text-sm font-bold">{court.name} <span className="font-medium text-[#657269]">· {court.sport} · {court.floor_type || 'Tipe lantai belum diisi'}</span></p>
                                    <p className="mt-1 text-xs text-[#657269]">{currency(court.price_per_hour)} / jam · {court.is_active ? 'Aktif' : 'Nonaktif'}</p>
                                </div>
                                <button type="button" onClick={() => setEditingCourtId(editingCourtId === court.id ? null : court.id)} className="grid size-9 place-items-center rounded-lg border border-[#dfe6e1]" aria-label={`Edit ${court.name}`}>
                                    <Pencil className="size-3.5" />
                                </button>
                            </div>
                            {editingCourtId === court.id && (
                                <CourtForm venue={venue} court={court} sports={sports} onDone={() => setEditingCourtId(null)} />
                            )}
                        </div>
                    ))}
                </div>
            )}
        </article>
    );
}

export default function OwnerDashboard(props: Props) {
    const {
        tab, period, metrics, dailyRevenue, venues, sports, payments, recentBookings,
        courtPerformance, slotBlocks, selectedVenueId, auth, flash,
    } = props;
    const [scheduleVenueId, setScheduleVenueId] = useState(selectedVenueId ?? venues[0]?.id ?? 0);
    const selectedVenue = venues.find((venue) => venue.id === Number(scheduleVenueId));

    useEffect(() => {
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
    }, [flash]);

    const onTabChange = (nextTab: string) => router.get(route('owner.dashboard'), { tab: nextTab }, { preserveScroll: true });
    const selectPeriod = (nextPeriod: string) => router.get(route('owner.dashboard'), { tab: 'overview', period: nextPeriod }, { preserveScroll: true });

    return (
        <OwnerLayout name={auth.user?.name ?? 'Pemilik venue'} tab={tab} paymentCount={payments.length} onTabChange={onTabChange}>
            <Head title="Dasbor Pemilik Venue" />
            <Toaster position="top-right" richColors />
            {tab === 'overview' && <Overview period={period} metrics={metrics} dailyRevenue={dailyRevenue} venues={venues} performance={courtPerformance} bookings={recentBookings} onPeriod={selectPeriod} onTabChange={onTabChange} />}
            {tab === 'payments' && <Payments payments={payments} />}
            {tab === 'venues' && <Venues venues={venues} sports={sports} />}
            {tab === 'schedule' && (
                <Schedule
                    venues={venues}
                    selectedVenue={selectedVenue}
                    selectedVenueId={scheduleVenueId}
                    setSelectedVenueId={(id) => {
                        setScheduleVenueId(id);
                        router.get(route('owner.dashboard'), { tab: 'schedule', venue_id: id }, { preserveScroll: true });
                    }}
                    blocks={slotBlocks}
                />
            )}
        </OwnerLayout>
    );
}

function PageHeading({ eyebrow, title, description, children }: {
    eyebrow: string;
    title: string;
    description: string;
    children?: React.ReactNode;
}) {
    return (
        <header className="flex flex-col gap-4 border-b border-[#dfe6e1] pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p className="text-[10px] font-extrabold uppercase tracking-[0.18em] text-[#16734c]">{eyebrow}</p>
                <h1 className="mt-1.5 font-[Manrope] text-2xl font-extrabold tracking-tight sm:text-3xl">{title}</h1>
                <p className="mt-1.5 max-w-2xl text-sm leading-6 text-[#657269]">{description}</p>
            </div>
            {children}
        </header>
    );
}

function Overview({ period, metrics, dailyRevenue, venues, performance, bookings, onPeriod, onTabChange }: {
    period: Props['period'];
    metrics: Props['metrics'];
    dailyRevenue: Props['dailyRevenue'];
    venues: Venue[];
    performance: Props['courtPerformance'];
    bookings: Props['recentBookings'];
    onPeriod: (period: string) => void;
    onTabChange: (tab: string) => void;
}) {
    const periodOptions: Array<[Props['period'], string]> = [['today', 'Hari ini'], ['week', '7 hari'], ['month', '30 hari']];
    const maxRevenue = Math.max(1, ...dailyRevenue.map((day) => day.revenue));
    return (
        <div className="space-y-6">
            <PageHeading eyebrow="Performa bisnis" title="Ringkasan operasional" description="Pantau pemesanan, pendapatan, dan kapasitas lapangan Anda.">
                <div className="flex w-fit rounded-xl border border-[#dfe6e1] bg-white p-1">
                    {periodOptions.map(([value, label]) => (
                        <button key={value} type="button" onClick={() => onPeriod(value)} className={`rounded-lg px-3 py-2 text-xs font-bold ${period === value ? 'bg-[#17211b] text-white' : 'text-[#657269]'}`}>{label}</button>
                    ))}
                </div>
            </PageHeading>

            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <MetricCard label="Total pemesanan" value={metrics.booking_count.toLocaleString('id-ID')} foot="Dalam periode terpilih" icon={<CalendarDays className="size-4" />} />
                <MetricCard label="Pendapatan terkonfirmasi" value={currency(metrics.revenue)} foot="Booking terkonfirmasi dan selesai" icon={<Wallet className="size-4" />} />
                <MetricCard label="Okupansi lapangan" value={`${metrics.occupancy_rate}%`} foot={`${metrics.active_courts} lapangan aktif · ${metrics.capacity_hours} jam kapasitas`} icon={<TrendingUp className="size-4" />} />
                <button type="button" onClick={() => onTabChange('payments')} className="rounded-2xl border border-[#dfe6e1] bg-white p-4 text-left hover:border-[#b9c9bf]">
                    <div className="flex items-center justify-between text-[#657269]"><span className="text-xs font-bold">Menunggu verifikasi</span><span className="grid size-8 place-items-center rounded-lg bg-amber-50 text-amber-800"><Clock3 className="size-4" /></span></div>
                    <p className="mt-3 font-[Manrope] text-2xl font-extrabold">{metrics.pending_payments}</p>
                    <p className="mt-1 text-[11px] font-semibold text-[#16734c]">Tinjau pembayaran masuk</p>
                </button>
            </div>

            <section className="rounded-2xl border border-[#dfe6e1] bg-white p-5">
                <div className="mb-5 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 className="font-[Manrope] text-sm font-extrabold">Tren pendapatan</h2>
                        <p className="mt-1 text-xs text-[#657269]">Pemesanan terkonfirmasi dan selesai per hari.</p>
                    </div>
                    <p className="text-xs font-bold text-[#16734c]">{currency(metrics.revenue)}</p>
                </div>
                <div aria-hidden="true" className="flex h-32 items-end gap-1 border-b border-[#e7ede8]">
                    {dailyRevenue.map((day) => {
                        const height = Math.max(3, (day.revenue / maxRevenue) * 100);
                        return (
                            <div key={day.date} className="group relative flex h-full min-w-0 flex-1 items-end">
                                <div
                                    title={`${day.date}: ${currency(day.revenue)}`}
                                    className={`w-full rounded-t-sm ${day.revenue > 0 ? 'bg-[#25885d] group-hover:bg-[#16734c]' : 'bg-[#edf2ef]'}`}
                                    style={{ height: `${height}%` }}
                                />
                            </div>
                        );
                    })}
                </div>
                <div aria-hidden="true" className="mt-2 flex justify-between text-[10px] text-[#89968e]">
                    <span>{dailyRevenue[0]?.label}</span>
                    {dailyRevenue.length > 1 && <span>{dailyRevenue[dailyRevenue.length - 1]?.label}</span>}
                </div>
                <ol className="sr-only">
                    {dailyRevenue.map((day) => <li key={day.date}>{day.date}: {currency(day.revenue)}</li>)}
                </ol>
            </section>

            <section className="overflow-hidden rounded-2xl border border-[#dfe6e1] bg-white">
                <div className="flex items-center justify-between border-b border-[#edf1ee] px-5 py-4">
                    <div><h2 className="font-[Manrope] text-sm font-extrabold">Performa per lapangan</h2><p className="mt-1 text-xs text-[#89968e]">{venues.reduce((count, venue) => count + venue.courts.length, 0)} lapangan terdaftar</p></div>
                    <Building2 className="size-4 text-[#89968e]" />
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[680px] text-left text-xs">
                        <thead className="bg-[#f9fbfa] text-[#657269]"><tr>{['Lapangan', 'Venue', 'Olahraga', 'Tarif / jam', 'Booking', 'Pendapatan'].map((heading) => <th key={heading} className="px-4 py-3 font-bold">{heading}</th>)}</tr></thead>
                        <tbody className="divide-y divide-[#edf1ee]">
                            {performance.length ? performance.map((court) => (
                                <tr key={court.id}>
                                    <td className="px-4 py-3 font-bold">{court.name}</td><td className="px-4 py-3 text-[#657269]">{court.venue}</td>
                                    <td className="px-4 py-3 text-[#657269]">{court.sport ?? '—'}</td>
                                    <td className="px-4 py-3">{currency(court.price_per_hour)}</td><td className="px-4 py-3">{court.booking_count}</td>
                                    <td className="px-4 py-3 font-bold text-[#16734c]">{currency(court.revenue)}</td>
                                </tr>
                            )) : <tr><td colSpan={6} className="px-4 py-10 text-center text-[#89968e]">Belum ada venue atau lapangan.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </section>

            <section className="overflow-hidden rounded-2xl border border-[#dfe6e1] bg-white">
                <div className="border-b border-[#edf1ee] px-5 py-4"><h2 className="font-[Manrope] text-sm font-extrabold">Pemesanan terbaru</h2></div>
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[720px] text-left text-xs">
                        <thead className="bg-[#f9fbfa] text-[#657269]"><tr>{['Kode', 'Pemain', 'Lapangan', 'Jadwal', 'Status', 'Total'].map((heading) => <th key={heading} className="px-4 py-3 font-bold">{heading}</th>)}</tr></thead>
                        <tbody className="divide-y divide-[#edf1ee]">
                            {bookings.length ? bookings.map((booking) => (
                                <tr key={booking.code}><td className="px-4 py-3 font-mono font-bold">{booking.code}</td><td className="px-4 py-3">{booking.player ?? '—'}</td><td className="px-4 py-3">{booking.court ?? '—'} · {booking.venue ?? '—'}</td><td className="px-4 py-3">{booking.date} · {booking.start_time}–{booking.end_time}</td><td className="px-4 py-3">{statusNames[booking.status] ?? booking.status}</td><td className="px-4 py-3 font-bold">{currency(booking.total_price)}</td></tr>
                            )) : <tr><td colSpan={6} className="px-4 py-10 text-center text-[#89968e]">Belum ada pemesanan dalam periode ini.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    );
}

function MetricCard({ label, value, foot, icon }: { label: string; value: string; foot: string; icon: React.ReactNode }) {
    return (
        <article className="rounded-2xl border border-[#dfe6e1] bg-white p-4">
            <div className="flex items-center justify-between gap-3"><h2 className="text-xs font-bold text-[#657269]">{label}</h2><span className="grid size-8 place-items-center rounded-lg bg-[#edf2ef] text-[#16734c]">{icon}</span></div>
            <p className="mt-3 truncate font-[Manrope] text-xl font-extrabold tabular-nums">{value}</p>
            <p className="mt-1 text-[10px] leading-4 text-[#89968e]">{foot}</p>
        </article>
    );
}

function Payments({ payments }: { payments: Props['payments'] }) {
    return (
        <div className="space-y-5">
            <PageHeading eyebrow="Tinjauan transaksi" title="Verifikasi pembayaran" description="Pastikan bukti transfer sesuai sebelum mengonfirmasi pemesanan." />
            {payments.length ? payments.map((payment) => (
                <PaymentCard key={payment.id} payment={payment} />
            )) : (
                <div className="rounded-2xl border border-dashed border-[#ccd6cf] bg-white px-6 py-14 text-center">
                    <Check className="mx-auto size-7 text-[#16734c]" />
                    <h2 className="mt-3 font-[Manrope] font-extrabold">Semua pembayaran sudah ditinjau</h2>
                    <p className="mt-1 text-sm text-[#657269]">Bukti transfer baru akan muncul pada halaman ini.</p>
                </div>
            )}
        </div>
    );
}

function PaymentCard({ payment }: { payment: Props['payments'][number] }) {
    const form = useForm({ decision: '', note: '' });
    const decide = (decision: 'verified' | 'rejected') => {
        if (decision === 'rejected' && !form.data.note.trim()) {
            form.setError('note', 'Tuliskan alasan penolakan agar pemain dapat memperbaiki bukti.');
            return;
        }
        if (decision === 'rejected' && !window.confirm(`Tolak bukti pembayaran ${payment.code}?`)) return;
        form.transform((data) => ({ ...data, decision }));
        form.post(route('owner.payments.decide', payment.code), { preserveScroll: true });
    };

    return (
        <article className="grid gap-5 rounded-2xl border border-[#dfe6e1] bg-white p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_300px]">
            <div>
                <div className="flex flex-wrap items-center gap-2">
                    <span className="font-mono text-xs font-extrabold text-[#16734c]">{payment.code}</span>
                    <span className="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-extrabold text-sky-800">Menunggu verifikasi</span>
                </div>
                <h2 className="mt-3 font-[Manrope] text-lg font-extrabold">{payment.player.name ?? 'Pemain'}</h2>
                {payment.player.phone && <p className="mt-1 text-xs text-[#657269]">{payment.player.phone}</p>}
                <p className="mt-3 text-sm text-[#536159]">{payment.venue} · {payment.court}</p>
                <p className="mt-1 text-xs text-[#657269]">{payment.date} · {payment.start_time}–{payment.end_time}</p>
                <p className="mt-4 font-[Manrope] text-xl font-extrabold">{currency(payment.total_price)}</p>
                {payment.note && <p className="mt-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-900">Catatan sebelumnya: {payment.note}</p>}
            </div>
            <div className="space-y-3">
                {payment.proof_url ? (
                    <>
                        <a href={payment.proof_url} target="_blank" rel="noopener noreferrer" className="block overflow-hidden rounded-xl border border-[#dfe6e1] bg-[#f9fbfa]">
                            <img src={payment.proof_url} alt={`Bukti pembayaran ${payment.code}`} className="aspect-video w-full object-contain" />
                            <span className="block px-3 py-2 text-center text-xs font-bold text-[#16734c]">Buka bukti penuh</span>
                        </a>
                        <button type="button" disabled={form.processing} onClick={() => decide('verified')} className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#16734c] text-sm font-bold text-white hover:bg-[#145b40] disabled:opacity-50">
                            <Check className="size-4" /> Verifikasi & konfirmasi
                        </button>
                    </>
                ) : (
                    <p role="status" className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">Bukti transfer tidak tersedia. Tolak dengan alasan agar pemain dapat mengirim ulang.</p>
                )}
                <label className="block">
                    <span className="mb-1.5 block text-xs font-bold text-[#536159]">Alasan penolakan</span>
                    <textarea value={form.data.note} onChange={(event) => form.setData('note', event.target.value)} rows={3} maxLength={1000} placeholder="Contoh: nominal transfer tidak sesuai" className="w-full rounded-xl border border-[#dfe6e1] p-3 text-xs outline-none focus:border-[#25885d]" />
                    {form.errors.note && <span className="mt-1 block text-xs text-red-700">{form.errors.note}</span>}
                </label>
                <button type="button" disabled={form.processing} onClick={() => decide('rejected')} className="h-10 w-full rounded-xl border border-rose-200 bg-rose-50 text-xs font-bold text-rose-800 hover:bg-rose-100 disabled:opacity-50">
                    Tolak dengan alasan
                </button>
            </div>
        </article>
    );
}

function Venues({ venues, sports }: { venues: Venue[]; sports: Props['sports'] }) {
    return (
        <div className="space-y-5">
            <PageHeading eyebrow="Kelola bisnis" title="Venue & lapangan" description="Informasi venue, tarif, serta status lapangan Anda. Perubahan data tetap melewati validasi server." />
            <CreateVenueForm />
            {venues.length ? venues.map((venue) => <VenueCard key={venue.id} venue={venue} sports={sports} />) : (
                <div className="rounded-2xl border border-dashed border-[#ccd6cf] bg-white px-6 py-14 text-center">
                    <Building2 className="mx-auto size-7 text-[#89968e]" />
                    <h2 className="mt-3 font-[Manrope] font-extrabold">Belum ada venue terdaftar</h2>
                    <p className="mt-1 text-sm text-[#657269]">Gunakan formulir di atas untuk mendaftarkan venue pertama Anda.</p>
                </div>
            )}
        </div>
    );
}

function Schedule({ venues, selectedVenue, selectedVenueId, setSelectedVenueId, blocks }: {
    venues: Venue[];
    selectedVenue?: Venue;
    selectedVenueId: number;
    setSelectedVenueId: (id: number) => void;
    blocks: Props['slotBlocks'];
}) {
    const initialHours = useMemo(() => Object.fromEntries(weekDays.map((day) => {
        const stored = selectedVenue?.operating_hours.find((hours) => hours.day_of_week === day);
        return [day, {
            day_of_week: day,
            open_time: stored?.open_time ?? '07:00',
            close_time: stored?.close_time ?? '23:00',
            is_closed: stored?.is_closed ?? false,
        }];
    })), [selectedVenue]);
    const hoursForm = useForm({ hours: initialHours });
    const blockForm = useForm({
        court_id: selectedVenue?.courts.find((court) => court.is_active)?.id ?? '',
        date: localDate(1),
        start_time: '14:00',
        end_time: '16:00',
        reason: '',
    });
    const selectedVenueBlocks = blocks.filter((block) => selectedVenue?.courts.some((court) => court.id === block.court_id));

    useEffect(() => {
        hoursForm.setData('hours', initialHours);
    }, [selectedVenueId]);
    useEffect(() => {
        blockForm.setData('court_id', selectedVenue?.courts.find((court) => court.is_active)?.id ?? '');
    }, [selectedVenueId]);

    const saveHours = (event: FormEvent) => {
        event.preventDefault();
        if (!selectedVenue) return;
        hoursForm.put(route('owner.operating-hours.update', selectedVenue.slug), { preserveScroll: true });
    };

    const createBlock = (event: FormEvent) => {
        event.preventDefault();
        blockForm.post(route('owner.slot-blocks.store'), { preserveScroll: true, onSuccess: () => blockForm.reset('reason') });
    };

    const deleteBlock = (id: number) => {
        if (!window.confirm('Hapus blokir ini dan buka kembali slotnya?')) return;
        router.delete(route('owner.slot-blocks.destroy', id), { preserveScroll: true });
    };

    const changeHour = (day: number, field: keyof OperatingHour, value: string | boolean) => {
        hoursForm.setData('hours', {
            ...hoursForm.data.hours,
            [day]: { ...hoursForm.data.hours[day], [field]: value },
        });
    };

    return (
        <div className="space-y-5">
            <PageHeading eyebrow="Pengaturan jadwal" title="Jam operasional & blokir" description="Atur jam buka mingguan dan blokir slot untuk perawatan atau acara internal." />
            {venues.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#ccd6cf] bg-white p-8 text-sm text-[#657269]">Daftarkan venue terlebih dahulu untuk mengatur jadwal.</div>
            ) : (
                <>
                    <label className="block max-w-sm">
                        <span className="mb-1.5 block text-xs font-bold text-[#536159]">Pilih venue</span>
                        <select value={selectedVenueId} onChange={(event) => setSelectedVenueId(Number(event.target.value))} className="h-11 w-full rounded-xl border border-[#dfe6e1] bg-white px-3 text-sm">
                            {venues.map((venue) => <option key={venue.id} value={venue.id}>{venue.name}</option>)}
                        </select>
                    </label>

                    {selectedVenue && (
                        <section className="rounded-2xl border border-[#dfe6e1] bg-white p-4 sm:p-5">
                            <h2 className="font-[Manrope] text-base font-extrabold">Jam operasional per hari</h2>
                            <p className="mt-1 text-xs text-[#657269]">Pilih jam penuh; venue dapat tutup hingga pukul 24:00.</p>
                            <form onSubmit={saveHours} className="mt-4 space-y-2">
                                {weekDays.map((day) => {
                                    const row = hoursForm.data.hours[day];
                                    return (
                                        <div key={day} className={`grid grid-cols-2 gap-3 rounded-xl border p-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end ${row.is_closed ? 'border-[#edf1ee] bg-[#f9fbfa]' : 'border-[#e7ede8]'}`}>
                                            <span className="col-span-2 text-sm font-extrabold sm:col-span-1 sm:pb-2">{dayLabels[day]}</span>
                                            <label className="text-[10px] font-bold text-[#657269]">Buka
                                                <input type="time" step={3600} value={row.open_time} disabled={row.is_closed} onChange={(event) => changeHour(day, 'open_time', event.target.value)} className="mt-1 h-9 w-full rounded-lg border border-[#dfe6e1] bg-white px-2 text-xs disabled:opacity-50" />
                                            </label>
                                            <label className="text-[10px] font-bold text-[#657269]">Tutup
                                                <select value={row.close_time} disabled={row.is_closed} onChange={(event) => changeHour(day, 'close_time', event.target.value)} className="mt-1 h-9 w-full rounded-lg border border-[#dfe6e1] bg-white px-2 text-xs disabled:opacity-50">
                                                    {Array.from({ length: 24 }, (_, hour) => `${String(hour + 1).padStart(2, '0')}:00`).map((time) => <option key={time} value={time}>{time}</option>)}
                                                </select>
                                            </label>
                                            <label className="flex items-center gap-2 self-center text-xs font-bold text-[#536159]">
                                                <input type="checkbox" checked={row.is_closed} onChange={(event) => changeHour(day, 'is_closed', event.target.checked)} className="size-4 accent-[#16734c]" /> Libur
                                            </label>
                                        </div>
                                    );
                                })}
                                {Object.entries(hoursForm.errors).map(([field, error]) => <p key={field} className="text-xs font-semibold text-red-700">{error}</p>)}
                                <button disabled={hoursForm.processing} className="h-11 rounded-xl bg-[#16734c] px-5 text-sm font-bold text-white disabled:opacity-50">
                                    {hoursForm.processing ? 'Menyimpan…' : 'Simpan jam operasional'}
                                </button>
                            </form>
                        </section>
                    )}
                </>
            )}

            <section className="rounded-2xl border border-[#dfe6e1] bg-white p-4 sm:p-5">
                <h2 className="font-[Manrope] text-base font-extrabold">Blokir slot manual</h2>
                <p className="mt-1 text-xs text-[#657269]">Slot yang sudah dipesan aktif atau berada di luar jam operasional akan ditolak oleh server.</p>
                {venues.flatMap((venue) => venue.courts.filter((court) => court.is_active).map((court) => ({ venue, court }))).length === 0 ? (
                    <p className="mt-4 rounded-xl bg-[#f4f7f5] p-4 text-sm text-[#657269]">Belum ada lapangan aktif yang dapat dijadwalkan.</p>
                ) : (
                    <form onSubmit={createBlock} className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
                        <label className="block xl:col-span-2">
                            <span className="mb-1.5 block text-xs font-bold text-[#536159]">Lapangan</span>
                            <select value={blockForm.data.court_id} onChange={(event) => blockForm.setData('court_id', Number(event.target.value))} className="h-10 w-full rounded-xl border border-[#dfe6e1] bg-white px-3 text-sm">
                                {venues.flatMap((venue) => venue.courts.filter((court) => court.is_active).map((court) => <option key={court.id} value={court.id}>{venue.name} — {court.name}</option>))}
                            </select>
                            {blockForm.errors.court_id && <span className="mt-1 block text-xs text-red-700">{blockForm.errors.court_id}</span>}
                        </label>
                        <Field label="Tanggal" type="date" min={localDate()} value={blockForm.data.date} onChange={(event) => blockForm.setData('date', event.target.value)} error={blockForm.errors.date} required />
                        <Field label="Mulai" type="time" step={3600} value={blockForm.data.start_time} onChange={(event) => blockForm.setData('start_time', event.target.value)} error={blockForm.errors.start_time} required />
                        <Field label="Selesai (boleh 24:00)" type="text" inputMode="numeric" pattern="(?:[01][0-9]|2[0-3]|24):00" value={blockForm.data.end_time} onChange={(event) => blockForm.setData('end_time', event.target.value)} error={blockForm.errors.end_time} required />
                        <Field label="Alasan" className="sm:col-span-2 xl:col-span-4" value={blockForm.data.reason} onChange={(event) => blockForm.setData('reason', event.target.value)} error={blockForm.errors.reason} maxLength={255} required placeholder="Perawatan lapangan / acara internal" />
                        <button disabled={blockForm.processing} className="h-10 rounded-xl bg-[#17211b] px-4 text-xs font-bold text-white disabled:opacity-50">
                            {blockForm.processing ? 'Menyimpan…' : 'Blokir slot'}
                        </button>
                    </form>
                )}

                <div className="mt-6 border-t border-[#edf1ee] pt-4">
                    <h3 className="text-xs font-extrabold">Jadwal yang diblokir</h3>
                    {selectedVenueBlocks.length ? selectedVenueBlocks.map((block) => (
                        <div key={block.id} className="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1ee] py-3 last:border-0">
                            <div><p className="text-sm font-bold">{block.court} · {block.date} · {block.start_time}–{block.end_time}</p><p className="mt-1 text-xs text-[#657269]">{block.reason}</p></div>
                            <button type="button" onClick={() => deleteBlock(block.id)} className="flex h-9 items-center gap-2 rounded-xl border border-rose-200 px-3 text-xs font-bold text-rose-800 hover:bg-rose-50">
                                <Trash2 className="size-3.5" /> Hapus blokir
                            </button>
                        </div>
                    )) : <p className="mt-3 text-sm text-[#89968e]">Belum ada slot yang diblokir manual.</p>}
                </div>
            </section>
        </div>
    );
}

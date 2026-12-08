import { Head, Link, router, useForm } from '@inertiajs/react';
import { Building2, CalendarDays, Check, CircleDollarSign, Clock3, Flag, MapPinned, Search, ShieldCheck, Users, X } from 'lucide-react';
import { FormEvent, ReactNode, useEffect, useState } from 'react';
import { route } from 'ziggy-js';
import { toast, Toaster } from 'sonner';
import AdminLayout from '../../layouts/AdminLayout';
import { AuthProps } from '../../types';

type AdminTab = 'stats' | 'venues' | 'users' | 'sparrings';

interface PageInfo {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Venue {
    id: number;
    name: string;
    address: string;
    city: string;
    description: string | null;
    photo_url: string;
    status: string;
    courts_count: number;
    owner: { name: string | null; email: string | null };
    created_at: string | null;
}

interface User {
    id: number;
    name: string;
    email: string;
    role: 'player' | 'owner' | 'admin' | string;
    is_active: boolean;
    joined_at: string | null;
    can_change_status: boolean;
}

interface Sparring {
    id: number;
    team_name: string;
    sport: string | null;
    level: string;
    players_needed: number;
    status: string;
    can_moderate: boolean;
    creator: string | null;
    note: string | null;
    booking: {
        code: string;
        date: string;
        start_time: string;
        end_time: string;
        court: string | null;
        venue: string | null;
        city: string | null;
    } | null;
}

interface Props extends AuthProps {
    tab: AdminTab;
    stats: {
        users: number;
        venues: number;
        approved_venues: number;
        pending_venues: number;
        bookings: number;
        sparrings: number;
        volume: number;
    };
    venueStatusCounts: Record<'approved' | 'pending' | 'rejected' | 'inactive', number>;
    pendingVenues: Venue[];
    venues: Venue[];
    venuesPagination: PageInfo | null;
    users: User[];
    usersPagination: PageInfo | null;
    sparrings: Sparring[];
    sparringsPagination: PageInfo | null;
    search: string;
}

const currency = (value: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);

const dateLabel = (value: string | null) => value
    ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(`${value}T00:00:00`))
    : '—';

const roleLabels: Record<string, string> = { player: 'Pemain', owner: 'Pemilik venue', admin: 'Admin' };
const venueStatusLabels: Record<string, string> = { pending: 'Menunggu', approved: 'Disetujui', rejected: 'Ditolak', inactive: 'Nonaktif' };
const sparringStatusLabels: Record<string, string> = {
    open: 'Terbuka',
    matched: 'Sudah mendapat lawan',
    closed: 'Ditutup',
    cancelled: 'Dibatalkan',
};

const surface = 'rounded-2xl border border-[#dfe6e1] bg-white';
const buttonPrimary = 'inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-[#17211b] px-4 text-xs font-bold text-white hover:bg-[#26352c] disabled:cursor-not-allowed disabled:opacity-50';
const buttonSecondary = 'inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-[#dfe6e1] bg-white px-4 text-xs font-bold text-[#536159] hover:bg-[#f4f7f5] disabled:cursor-not-allowed disabled:opacity-50';

export default function AdminDashboard(props: Props) {
    const {
        tab, stats, venueStatusCounts, pendingVenues, venues, venuesPagination,
        users, usersPagination, sparrings, sparringsPagination, search, auth, flash,
    } = props;
    const changeTab = (nextTab: AdminTab) => router.get(route('admin.dashboard'), { tab: nextTab }, { preserveScroll: true });

    useEffect(() => {
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
        if (flash.info) toast.info(flash.info);
    }, [flash.success, flash.error, flash.info]);

    const headings: Record<AdminTab, { eyebrow: string; title: string; description: string }> = {
        stats: { eyebrow: 'ArenaBook · administrasi', title: 'Ringkasan platform', description: 'Pantau kesehatan operasional dan antrean yang membutuhkan tinjauan.' },
        venues: { eyebrow: 'Kurasi venue', title: 'Persetujuan venue', description: 'Tinjau kelengkapan data pemilik sebelum venue ditampilkan kepada pemain.' },
        users: { eyebrow: 'Akun & akses', title: 'Kelola pengguna', description: 'Cari akun dan kelola status akses dengan perlindungan untuk akun admin.' },
        sparrings: { eyebrow: 'Keamanan komunitas', title: 'Moderasi sparring', description: 'Tinjau postingan komunitas dan batalkan hanya jika diperlukan.' },
    };
    const heading = headings[tab];

    return (
        <AdminLayout
            name={auth.user?.name ?? 'Admin'}
            tab={tab}
            pendingVenueCount={stats.pending_venues}
            onTabChange={changeTab}
        >
            <Head title={heading.title} />
            <Toaster position="top-right" richColors />
            <div className="space-y-6">
                <PageHeading {...heading}>
                    {tab === 'users' && <UserSearch initialSearch={search} />}
                </PageHeading>
                {tab === 'stats' && <Overview stats={stats} venueStatusCounts={venueStatusCounts} pendingVenues={pendingVenues} />}
                {tab === 'venues' && <Venues venues={venues} pagination={venuesPagination} />}
                {tab === 'users' && <UsersTable users={users} pagination={usersPagination} />}
                {tab === 'sparrings' && <Sparrings sparrings={sparrings} pagination={sparringsPagination} />}
            </div>
        </AdminLayout>
    );
}

function PageHeading({ eyebrow, title, description, children }: {
    eyebrow: string;
    title: string;
    description: string;
    children?: ReactNode;
}) {
    return (
        <header className="flex flex-col gap-4 border-b border-[#dfe6e1] pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p className="text-[10px] font-extrabold uppercase tracking-[0.18em] text-[#16734c]">{eyebrow}</p>
                <h1 className="mt-1.5 font-[Manrope] text-2xl font-extrabold tracking-tight sm:text-3xl">{title}</h1>
                <p className="mt-1.5 max-w-2xl text-sm leading-6 text-[#657269]">{description}</p>
            </div>
            {children}
        </header>
    );
}

function Overview({ stats, venueStatusCounts, pendingVenues }: {
    stats: Props['stats'];
    venueStatusCounts: Props['venueStatusCounts'];
    pendingVenues: Venue[];
}) {
    const metricCards = [
        { label: 'Pengguna terdaftar', value: stats.users.toLocaleString('id-ID'), foot: 'Seluruh peran', icon: <Users className="size-4" /> },
        { label: 'Venue disetujui', value: stats.approved_venues.toLocaleString('id-ID'), foot: `Dari ${stats.venues.toLocaleString('id-ID')} venue`, icon: <Building2 className="size-4" /> },
        { label: 'Total pemesanan', value: stats.bookings.toLocaleString('id-ID'), foot: 'Semua status booking', icon: <CalendarDays className="size-4" /> },
        { label: 'Volume booking terkonfirmasi', value: currency(stats.volume), foot: 'Terkonfirmasi dan selesai', icon: <CircleDollarSign className="size-4" /> },
    ];

    return (
        <>
            <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                {metricCards.map((metric) => <MetricCard key={metric.label} {...metric} />)}
            </section>

            <section className="grid gap-4 xl:grid-cols-[minmax(0,1.3fr)_minmax(18rem,0.7fr)]">
                <div className={`${surface} p-5`}>
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <h2 className="font-[Manrope] text-sm font-extrabold">Status venue</h2>
                            <p className="mt-1 text-xs text-[#657269]">Distribusi seluruh pendaftaran venue.</p>
                        </div>
                        <MapPinned className="size-4 text-[#89968e]" />
                    </div>
                    <VenueStatusChart counts={venueStatusCounts} />
                </div>
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    <button type="button" onClick={() => router.get(route('admin.dashboard'), { tab: 'venues' }, { preserveScroll: true })} className={`${surface} flex items-center justify-between gap-3 p-5 text-left hover:border-[#c5d2c9]`}>
                        <span>
                            <span className="block text-xs font-bold text-[#657269]">Menunggu persetujuan</span>
                            <span className="mt-1 block font-[Manrope] text-2xl font-extrabold tabular-nums">{stats.pending_venues.toLocaleString('id-ID')}</span>
                        </span>
                        <span className="grid size-10 place-items-center rounded-xl bg-amber-50 text-amber-800"><Clock3 className="size-4" /></span>
                    </button>
                    <article className={`${surface} flex items-center justify-between gap-3 p-5`}>
                        <span>
                            <span className="block text-xs font-bold text-[#657269]">Total postingan sparring</span>
                            <span className="mt-1 block font-[Manrope] text-2xl font-extrabold tabular-nums">{stats.sparrings.toLocaleString('id-ID')}</span>
                        </span>
                        <span className="grid size-10 place-items-center rounded-xl bg-[#edf2ef] text-[#16734c]"><Flag className="size-4" /></span>
                    </article>
                </div>
            </section>

            <section className={`${surface} overflow-hidden`}>
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1ee] px-5 py-4">
                    <div>
                        <h2 className="font-[Manrope] text-sm font-extrabold">Antrean venue terbaru</h2>
                        <p className="mt-1 text-xs text-[#657269]">Pendaftaran yang menunggu tinjauan admin.</p>
                    </div>
                    <Link href={route('admin.dashboard', { tab: 'venues' })} className="text-xs font-bold text-[#16734c] hover:underline">Lihat semua</Link>
                </div>
                {pendingVenues.length ? (
                    <div className="divide-y divide-[#edf1ee]">
                        {pendingVenues.map((venue) => (
                            <div key={venue.id} className="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div className="min-w-0">
                                    <h3 className="truncate text-sm font-bold">{venue.name} <span className="font-medium text-[#657269]">· {venue.city}</span></h3>
                                    <p className="mt-1 text-xs text-[#657269]">{venue.owner.name ?? 'Pemilik tidak tersedia'} · {venue.courts_count} lapangan</p>
                                </div>
                                <VenueStatusActions venue={venue} compact />
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="px-5 py-10 text-center">
                        <Check className="mx-auto size-6 text-[#16734c]" />
                        <p className="mt-2 text-sm font-bold">Antrean venue kosong</p>
                        <p className="mt-1 text-xs text-[#657269]">Pendaftaran baru akan muncul di sini.</p>
                    </div>
                )}
            </section>
        </>
    );
}

function MetricCard({ label, value, foot, icon }: { label: string; value: string; foot: string; icon: ReactNode }) {
    return (
        <article className={`${surface} min-w-0 p-4`}>
            <div className="flex items-center justify-between gap-3 text-[#657269]">
                <h2 className="text-xs font-bold">{label}</h2>
                <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-[#edf2ef] text-[#16734c]">{icon}</span>
            </div>
            <p className="mt-3 truncate font-[Manrope] text-xl font-extrabold tabular-nums">{value}</p>
            <p className="mt-1 text-[10px] leading-4 text-[#89968e]">{foot}</p>
        </article>
    );
}

function VenueStatusChart({ counts }: { counts: Props['venueStatusCounts'] }) {
    const rows = [
        { key: 'approved', label: 'Disetujui', value: counts.approved, color: 'bg-[#25885d]' },
        { key: 'pending', label: 'Menunggu', value: counts.pending, color: 'bg-amber-500' },
        { key: 'rejected', label: 'Ditolak', value: counts.rejected, color: 'bg-rose-500' },
        { key: 'inactive', label: 'Nonaktif', value: counts.inactive, color: 'bg-[#89968e]' },
    ];
    const total = rows.reduce((sum, row) => sum + row.value, 0);

    return (
        <div className="mt-6 space-y-4">
            <div aria-hidden="true" className="flex h-3 overflow-hidden rounded-full bg-[#edf2ef]">
                {rows.map((row) => (
                    <span key={row.key} className={row.color} style={{ width: `${total ? (row.value / total) * 100 : 0}%` }} />
                ))}
            </div>
            <div className="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                {rows.map((row) => (
                    <div key={row.key} className="flex items-center justify-between gap-3 text-xs">
                        <span className="flex items-center gap-2 text-[#657269]"><span aria-hidden="true" className={`size-2 rounded-full ${row.color}`} />{row.label}</span>
                        <span className="font-bold tabular-nums text-[#17211b]">{row.value.toLocaleString('id-ID')}</span>
                    </div>
                ))}
            </div>
            <p className="sr-only">Total venue {total}. {rows.map((row) => `${row.label}: ${row.value}`).join('. ')}.</p>
        </div>
    );
}

function Venues({ venues, pagination }: { venues: Venue[]; pagination: PageInfo | null }) {
    return (
        <section className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-xs text-[#657269]">{pagination?.total.toLocaleString('id-ID') ?? 0} venue terdaftar</p>
                <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#657269]"><ShieldCheck className="size-3.5 text-[#16734c]" /> Status perubahan dicatat di server</span>
            </div>
            {venues.length ? venues.map((venue) => <VenueCard key={venue.id} venue={venue} />) : (
                <div className={`${surface} px-6 py-12 text-center`}>
                    <Building2 className="mx-auto size-7 text-[#89968e]" />
                    <h2 className="mt-3 font-[Manrope] font-extrabold">Belum ada venue</h2>
                    <p className="mt-1 text-sm text-[#657269]">Venue yang didaftarkan pemilik akan tercatat di sini.</p>
                </div>
            )}
            <PaginationControls pagination={pagination} />
        </section>
    );
}

function VenueCard({ venue }: { venue: Venue }) {
    return (
        <article className={`${surface} grid min-w-0 gap-4 p-4 sm:grid-cols-[7rem_minmax(0,1fr)_auto] sm:items-center sm:p-5`}>
            <img src={venue.photo_url} alt="" className="h-36 w-full rounded-xl bg-[#edf2ef] object-cover sm:h-24 sm:w-28" />
            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-[Manrope] text-base font-extrabold">{venue.name}</h2>
                    <StatusBadge status={venue.status} labels={venueStatusLabels} />
                </div>
                <p className="mt-1 text-xs leading-5 text-[#657269]">{venue.address} · {venue.city}</p>
                <p className="mt-1 text-xs text-[#657269]">
                    Pemilik: {venue.owner.name ?? '—'}{venue.owner.email ? ` · ${venue.owner.email}` : ''} · {venue.courts_count} lapangan
                </p>
                {venue.description && <p className="mt-2 line-clamp-2 text-xs leading-5 text-[#89968e]">{venue.description}</p>}
            </div>
            <div className="sm:col-span-3 sm:flex sm:items-center sm:justify-between sm:border-t sm:border-[#edf1ee] sm:pt-3">
                <p className="text-[11px] text-[#89968e]">Terdaftar {dateLabel(venue.created_at)}</p>
                <VenueStatusActions venue={venue} />
            </div>
        </article>
    );
}

function VenueStatusActions({ venue, compact = false }: { venue: Venue; compact?: boolean }) {
    const form = useForm<{ status: 'approved' | 'rejected' }>({ status: 'approved' });
    const setStatus = (status: 'approved' | 'rejected') => {
        form.transform(() => ({ status }));
        form.put(route('admin.venues.status', venue.id), { preserveScroll: true });
    };

    return (
        <div className={`flex flex-wrap gap-2 ${compact ? 'shrink-0' : 'mt-3 sm:mt-0'}`}>
            {venue.status !== 'approved' && (
                <button type="button" disabled={form.processing} onClick={() => setStatus('approved')} className="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-[#16734c] px-3 text-xs font-bold text-white hover:bg-[#145b40] disabled:opacity-50">
                    <Check className="size-3.5" /> Setujui
                </button>
            )}
            {venue.status !== 'rejected' && (
                <button type="button" disabled={form.processing} onClick={() => setStatus('rejected')} className="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-bold text-rose-800 hover:bg-rose-100 disabled:opacity-50">
                    <X className="size-3.5" /> Tolak
                </button>
            )}
            {form.errors.status && <p className="w-full text-xs font-semibold text-rose-700" role="alert">{form.errors.status}</p>}
        </div>
    );
}

function UsersTable({ users, pagination }: { users: User[]; pagination: PageInfo | null }) {
    return (
        <section className={`${surface} overflow-hidden`}>
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf1ee] px-4 py-3.5 sm:px-5">
                <p className="text-xs text-[#657269]">
                    {pagination?.from ?? 0}–{pagination?.to ?? 0} dari {pagination?.total.toLocaleString('id-ID') ?? 0} akun
                </p>
                <span className="text-[11px] text-[#89968e]">Akun admin dilindungi dari perubahan status.</span>
            </div>
            <div className="overflow-x-auto">
                <table className="w-full min-w-[700px] text-left text-xs">
                    <thead className="bg-[#f9fbfa] text-[#657269]">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-bold">Nama &amp; email</th>
                            <th scope="col" className="px-4 py-3 font-bold">Peran</th>
                            <th scope="col" className="px-4 py-3 font-bold">Bergabung</th>
                            <th scope="col" className="px-4 py-3 font-bold">Status</th>
                            <th scope="col" className="px-4 py-3 text-right font-bold">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#edf1ee]">
                        {users.length ? users.map((user) => <UserRow key={user.id} user={user} />) : (
                            <tr><td colSpan={5} className="px-4 py-12 text-center text-[#657269]">Tidak ada pengguna yang cocok dengan pencarian.</td></tr>
                        )}
                    </tbody>
                </table>
            </div>
            <div className="px-4 pb-4 sm:px-5"><PaginationControls pagination={pagination} /></div>
        </section>
    );
}

function UserRow({ user }: { user: User }) {
    const form = useForm({ is_active: !user.is_active });
    const toggleStatus = () => {
        form.transform(() => ({ is_active: !user.is_active }));
        form.put(route('admin.users.status', user.id), { preserveScroll: true });
    };

    return (
        <tr>
            <td className="px-4 py-3">
                <p className="font-bold text-[#17211b]">{user.name}</p>
                <p className="mt-0.5 text-[#657269]">{user.email}</p>
            </td>
            <td className="px-4 py-3 text-[#536159]">{roleLabels[user.role] ?? user.role}</td>
            <td className="px-4 py-3 tabular-nums text-[#657269]">{dateLabel(user.joined_at)}</td>
            <td className="px-4 py-3"><StatusBadge status={user.is_active ? 'active' : 'inactive'} labels={{ active: 'Aktif', inactive: 'Nonaktif' }} /></td>
            <td className="px-4 py-3 text-right">
                {user.can_change_status ? (
                    <button type="button" onClick={toggleStatus} disabled={form.processing} className={`min-h-9 rounded-lg px-3 text-xs font-bold disabled:opacity-50 ${user.is_active ? 'bg-rose-50 text-rose-800 hover:bg-rose-100' : 'bg-[#eaf5ee] text-[#16734c] hover:bg-[#d9efe1]'}`}>
                        {form.processing ? 'Menyimpan…' : user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    </button>
                ) : (
                    <span className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#89968e]"><ShieldCheck className="size-3.5" /> Dilindungi</span>
                )}
            </td>
        </tr>
    );
}

function UserSearch({ initialSearch }: { initialSearch: string }) {
    const [query, setQuery] = useState(initialSearch);

    useEffect(() => setQuery(initialSearch), [initialSearch]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(route('admin.dashboard'), { tab: 'users', q: query.trim() }, { preserveScroll: true, replace: true });
    };

    return (
        <form onSubmit={submit} role="search" className="flex w-full gap-2 sm:w-auto">
            <label className="sr-only" htmlFor="admin-user-search">Cari nama, email, atau peran</label>
            <input
                id="admin-user-search"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Cari nama, email, peran"
                className="h-10 min-w-0 flex-1 rounded-xl border border-[#dfe6e1] bg-white px-3 text-xs outline-none focus:border-[#25885d] sm:w-64 sm:flex-none"
            />
            <button type="submit" className={buttonPrimary}><Search className="size-3.5" /> Cari</button>
        </form>
    );
}

function Sparrings({ sparrings, pagination }: { sparrings: Sparring[]; pagination: PageInfo | null }) {
    return (
        <section className="space-y-3">
            <div className="flex items-center justify-between text-xs text-[#657269]">
                <p>{pagination?.total.toLocaleString('id-ID') ?? 0} postingan sparring</p>
                <p className="hidden sm:block">Pembatalan memberi notifikasi kepada pembuat dan peserta yang diterima.</p>
            </div>
            {sparrings.length ? sparrings.map((sparring) => <SparringCard key={sparring.id} sparring={sparring} />) : (
                <div className={`${surface} px-6 py-12 text-center`}>
                    <Flag className="mx-auto size-7 text-[#89968e]" />
                    <h2 className="mt-3 font-[Manrope] font-extrabold">Belum ada postingan</h2>
                    <p className="mt-1 text-sm text-[#657269]">Postingan komunitas akan muncul di sini untuk ditinjau.</p>
                </div>
            )}
            <PaginationControls pagination={pagination} />
        </section>
    );
}

function SparringCard({ sparring }: { sparring: Sparring }) {
    const form = useForm({ reason: '', sparring: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (!window.confirm(`Batalkan postingan "${sparring.team_name}"?`)) return;
        form.post(route('admin.sparrings.cancel', sparring.id), { preserveScroll: true });
    };

    return (
        <article className={`${surface} grid min-w-0 gap-5 p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_19rem]`}>
            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-[Manrope] text-base font-extrabold">{sparring.team_name}</h2>
                    <StatusBadge status={sparring.status} labels={sparringStatusLabels} />
                </div>
                <p className="mt-2 text-xs text-[#536159]">{sparring.sport ?? 'Olahraga tidak tersedia'} · <span className="capitalize">{sparring.level}</span> · {sparring.players_needed} pemain dibutuhkan</p>
                <p className="mt-1 text-xs text-[#657269]">Dibuat oleh {sparring.creator ?? 'pengguna tidak tersedia'} · Booking {sparring.booking?.code ?? '—'}</p>
                {sparring.booking && (
                    <p className="mt-1 text-xs text-[#657269]">
                        {dateLabel(sparring.booking.date)} · {sparring.booking.start_time}–{sparring.booking.end_time}
                        {sparring.booking.court ? ` · ${sparring.booking.court}` : ''}
                        {sparring.booking.venue ? `, ${sparring.booking.venue}` : ''}
                        {sparring.booking.city ? ` · ${sparring.booking.city}` : ''}
                    </p>
                )}
                {sparring.note && <p className="mt-3 rounded-xl bg-[#f9fbfa] p-3 text-xs leading-5 text-[#536159]">{sparring.note}</p>}
            </div>
            {sparring.can_moderate ? (
                <form onSubmit={submit} className="space-y-2">
                    <label className="block text-xs font-bold text-[#536159]" htmlFor={`reason-${sparring.id}`}>Alasan moderasi
                        <textarea
                            id={`reason-${sparring.id}`}
                            value={form.data.reason}
                            onChange={(event) => form.setData('reason', event.target.value)}
                            rows={3}
                            maxLength={1000}
                            required
                            placeholder="Jelaskan alasan pembatalan"
                            aria-invalid={Boolean(form.errors.reason)}
                            aria-describedby={form.errors.reason ? `reason-error-${sparring.id}` : undefined}
                            className="mt-1.5 w-full resize-y rounded-xl border border-[#dfe6e1] bg-white px-3 py-2 text-xs outline-none focus:border-[#25885d]"
                        />
                    </label>
                    {form.errors.reason && <p id={`reason-error-${sparring.id}`} className="text-xs font-semibold text-rose-700" role="alert">{form.errors.reason}</p>}
                    {form.errors.sparring && <p className="text-xs font-semibold text-rose-700" role="alert">{form.errors.sparring}</p>}
                    <button type="submit" disabled={form.processing} className="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-rose-700 px-4 text-xs font-bold text-white hover:bg-rose-800 disabled:opacity-50">
                        <X className="size-3.5" /> {form.processing ? 'Memproses…' : 'Batalkan postingan'}
                    </button>
                </form>
            ) : (
                <p className="self-center text-xs text-[#89968e]">Tidak ada tindakan untuk status ini.</p>
            )}
        </article>
    );
}

function StatusBadge({ status, labels }: { status: string; labels: Record<string, string> }) {
    const classes = status === 'approved' || status === 'active' || status === 'open'
        ? 'bg-[#eaf5ee] text-[#16734c]'
        : status === 'pending' || status === 'matched'
            ? 'bg-amber-50 text-amber-800'
            : status === 'cancelled' || status === 'rejected' || status === 'inactive'
                ? 'bg-rose-50 text-rose-800'
                : 'bg-[#edf2ef] text-[#536159]';

    return <span className={`inline-flex rounded-full px-2.5 py-1 text-[10px] font-extrabold ${classes}`}>{labels[status] ?? status}</span>;
}

function PaginationControls({ pagination }: { pagination: PageInfo | null }) {
    if (!pagination || pagination.last_page < 2) return null;

    return (
        <nav className="flex flex-wrap items-center justify-between gap-3 py-2" aria-label="Navigasi halaman">
            <p className="text-xs text-[#657269]">
                Menampilkan {pagination.from ?? 0}–{pagination.to ?? 0} dari {pagination.total.toLocaleString('id-ID')}
            </p>
            <div className="flex items-center gap-2">
                {pagination.prev_page_url ? (
                    <Link href={pagination.prev_page_url} preserveScroll className={buttonSecondary}>Sebelumnya</Link>
                ) : <span aria-disabled="true" className={`${buttonSecondary} cursor-not-allowed opacity-50`}>Sebelumnya</span>}
                <span className="px-1 text-xs font-bold tabular-nums text-[#536159]">{pagination.current_page} / {pagination.last_page}</span>
                {pagination.next_page_url ? (
                    <Link href={pagination.next_page_url} preserveScroll className={buttonSecondary}>Berikutnya</Link>
                ) : <span aria-disabled="true" className={`${buttonSecondary} cursor-not-allowed opacity-50`}>Berikutnya</span>}
            </div>
        </nav>
    );
}

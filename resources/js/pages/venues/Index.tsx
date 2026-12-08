import { Head, Link, router } from '@inertiajs/react';
import { MapPin, Search, SlidersHorizontal, Star } from 'lucide-react';
import { FormEvent, useMemo, useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { AuthProps, Pagination } from '../../types';

interface SportOption {
    slug: string;
    name: string;
}

interface VenueItem {
    id: number;
    name: string;
    slug: string;
    address: string;
    city: string;
    photo_url: string;
    facilities: string[];
    sports: string[];
    court_count: number;
    minimum_price: number;
    peak_price: number;
    rating: number | null;
    review_count: number;
}

interface Props extends AuthProps {
    venues: VenueItem[];
    pagination: Pagination;
    sports: SportOption[];
    cities: string[];
    filters: {
        sport: string;
        city: string;
        max_price: number;
        q: string;
    };
}

const formatRupiah = (value: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);

export default function VenueIndex({ venues, pagination, sports, cities, filters }: Props) {
    const [q, setQ] = useState(filters.q);
    const [sport, setSport] = useState(filters.sport);
    const [city, setCity] = useState(filters.city);
    const [maxPrice, setMaxPrice] = useState(filters.max_price);

    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();
        router.get('/venues', { q, sport, city, max_price: maxPrice }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const resetFilters = () => {
        setQ('');
        setSport('all');
        setCity('all');
        setMaxPrice(1000000);
        router.get('/venues');
    };

    const activeFilterCount = useMemo(
        () => [q !== '', sport !== 'all', city !== 'all', maxPrice < 1000000].filter(Boolean).length,
        [q, sport, city, maxPrice],
    );

    return (
        <PublicLayout>
            <Head title="Cari Venue" />

            <section className="mx-auto max-w-7xl px-5 pb-12 pt-10 lg:px-8 lg:pt-14">
                <div className="flex flex-col gap-5 border-b border-[#dfe6e1] pb-7 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p className="mb-2 text-xs font-extrabold uppercase tracking-[0.18em] text-[#16734c]">Jelajahi arena</p>
                        <h1 className="font-[Manrope] text-4xl font-extrabold tracking-tight text-[#17211b] md:text-5xl">
                            Temukan venue terbaik
                        </h1>
                        <p className="mt-3 max-w-2xl text-sm leading-6 text-[#657269] md:text-base">
                            Bandingkan fasilitas, harga, dan slot lapangan dalam satu tampilan.
                        </p>
                    </div>
                    <p className="text-sm font-semibold text-[#657269]">
                        <span className="text-[#17211b]">{pagination.total}</span> venue ditemukan
                    </p>
                </div>

                <form onSubmit={applyFilters} className="mt-6 rounded-2xl border border-[#dfe6e1] bg-white p-4 shadow-[0_12px_40px_rgba(23,33,27,0.05)] md:p-5">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-end">
                        <label className="flex-1">
                            <span className="mb-2 block text-xs font-bold text-[#536159]">Nama atau lokasi</span>
                            <span className="relative block">
                                <Search className="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-[#89968e]" />
                                <input
                                    value={q}
                                    onChange={(event) => setQ(event.target.value)}
                                    placeholder="Cari venue atau alamat"
                                    className="h-11 w-full rounded-xl border border-[#dfe6e1] bg-[#f9fbfa] pl-10 pr-3 text-sm outline-none focus:border-[#25885d]"
                                />
                            </span>
                        </label>

                        <label className="lg:w-44">
                            <span className="mb-2 block text-xs font-bold text-[#536159]">Kota</span>
                            <select
                                value={city}
                                onChange={(event) => setCity(event.target.value)}
                                className="h-11 w-full rounded-xl border border-[#dfe6e1] bg-[#f9fbfa] px-3 text-sm outline-none focus:border-[#25885d]"
                            >
                                <option value="all">Semua Kota</option>
                                {cities.map((item) => <option key={item} value={item}>{item}</option>)}
                            </select>
                        </label>

                        <label className="lg:w-64">
                            <span className="mb-2 flex items-center justify-between text-xs font-bold text-[#536159]">
                                Tarif maksimum
                                <span className="text-[#16734c]">{formatRupiah(maxPrice)}</span>
                            </span>
                            <input
                                type="range"
                                min={50000}
                                max={1000000}
                                step={25000}
                                value={maxPrice}
                                onChange={(event) => setMaxPrice(Number(event.target.value))}
                                className="h-11 w-full accent-[#16734c]"
                            />
                        </label>

                        <button type="submit" className="h-11 rounded-xl bg-[#17211b] px-5 text-sm font-bold text-white hover:bg-[#16734c]">
                            Terapkan
                        </button>
                    </div>

                    <div className="mt-4 flex items-center gap-2 overflow-x-auto border-t border-[#edf1ee] pt-4">
                        <button
                            type="button"
                            onClick={() => setSport('all')}
                            className={`shrink-0 rounded-full px-3.5 py-2 text-xs font-bold ${sport === 'all' ? 'bg-[#16734c] text-white' : 'bg-[#edf2ef] text-[#536159]'}`}
                        >
                            Semua
                        </button>
                        {sports.map((item) => (
                            <button
                                key={item.slug}
                                type="button"
                                onClick={() => setSport(item.slug)}
                                className={`shrink-0 rounded-full px-3.5 py-2 text-xs font-bold ${sport === item.slug ? 'bg-[#16734c] text-white' : 'bg-[#edf2ef] text-[#536159]'}`}
                            >
                                {item.name}
                            </button>
                        ))}
                        {activeFilterCount > 0 && (
                            <button type="button" onClick={resetFilters} className="ml-auto shrink-0 text-xs font-bold text-[#657269] hover:text-[#17211b]">
                                Reset filter
                            </button>
                        )}
                    </div>
                </form>

                {venues.length === 0 ? (
                    <div className="mt-6 rounded-2xl border border-dashed border-[#ccd6cf] bg-white px-6 py-16 text-center">
                        <SlidersHorizontal className="mx-auto size-7 text-[#89968e]" />
                        <h2 className="mt-4 font-[Manrope] text-xl font-extrabold">Venue tidak ditemukan</h2>
                        <p className="mt-2 text-sm text-[#657269]">Coba keluarkan salah satu filter atau cari kota berbeda.</p>
                        <button type="button" onClick={resetFilters} className="mt-5 rounded-xl bg-[#17211b] px-4 py-2.5 text-sm font-bold text-white">
                            Tampilkan semua venue
                        </button>
                    </div>
                ) : (
                    <div className="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">
                        {venues.map((venue) => (
                            <article key={venue.id} className="group grid overflow-hidden rounded-2xl border border-[#dfe6e1] bg-white shadow-[0_10px_32px_rgba(23,33,27,0.04)] sm:grid-cols-[180px_1fr]">
                                <div className="min-h-44 overflow-hidden bg-[#e7ede8] sm:min-h-full">
                                    {venue.photo_url ? (
                                        <img src={venue.photo_url} alt={venue.name} className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]" />
                                    ) : (
                                        <div className="grid h-full min-h-44 place-items-center text-[#89968e]">
                                            <MapPin className="size-7" />
                                        </div>
                                    )}
                                </div>
                                <div className="flex min-h-56 flex-col justify-between p-5">
                                    <div>
                                        <div className="flex items-center justify-between gap-3 text-xs font-bold text-[#657269]">
                                            <span>{venue.sports.join(' · ') || 'Lapangan olahraga'}</span>
                                            <span className="flex shrink-0 items-center gap-1 text-[#17211b]">
                                                <Star className="size-3.5 fill-[#f2bc4b] text-[#f2bc4b]" />
                                                {venue.rating ?? 'Baru'}
                                            </span>
                                        </div>
                                        <h2 className="mt-3 font-[Manrope] text-xl font-extrabold tracking-tight">{venue.name}</h2>
                                        <p className="mt-2 flex items-start gap-2 text-sm leading-5 text-[#657269]">
                                            <MapPin className="mt-0.5 size-4 shrink-0" />
                                            {venue.address}, {venue.city}
                                        </p>
                                        {venue.facilities.length > 0 && (
                                            <p className="mt-3 line-clamp-2 text-xs leading-5 text-[#89968e]">
                                                {venue.facilities.join(' · ')}
                                            </p>
                                        )}
                                    </div>
                                    <div className="mt-5 flex items-end justify-between gap-3 border-t border-[#edf1ee] pt-4">
                                        <div>
                                            <p className="text-[11px] font-bold uppercase tracking-wide text-[#89968e]">Mulai</p>
                                            <p className="mt-1 text-sm font-extrabold">{formatRupiah(venue.minimum_price)} / jam</p>
                                        </div>
                                        <Link href={`/venues/${venue.slug}`} className="shrink-0 rounded-xl bg-[#16734c] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#145b40]">
                                            Cek slot
                                        </Link>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                {pagination.last_page > 1 && (
                    <nav className="mt-8 flex items-center justify-center gap-2" aria-label="Paginasi venue">
                        {Array.from({ length: pagination.last_page }, (_, index) => index + 1).map((page) => (
                            <button
                                key={page}
                                type="button"
                                onClick={() => router.get('/venues', { ...filters, page }, { preserveScroll: true })}
                                className={`size-10 rounded-xl text-sm font-bold ${page === pagination.current_page ? 'bg-[#17211b] text-white' : 'border border-[#dfe6e1] bg-white'}`}
                            >
                                {page}
                            </button>
                        ))}
                    </nav>
                )}
            </section>
        </PublicLayout>
    );
}

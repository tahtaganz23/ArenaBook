import { Head, Link, router, useForm } from '@inertiajs/react';
import { CalendarDays, Check, Clock3, MapPin, Star } from 'lucide-react';
import { useEffect, useMemo } from 'react';
import { toast, Toaster } from 'sonner';
import PublicLayout from '../../layouts/PublicLayout';
import { AuthProps } from '../../types';

interface Court {
    id: number;
    name: string;
    sport: string;
    floor_type: string;
    price_per_hour: number;
    peak_price: number | null;
}

interface Slot {
    hour: number;
    label: string;
    price: number;
    is_peak: boolean;
    state: 'available' | 'booked' | 'blocked' | 'past';
    reason: string | null;
}

interface Props extends AuthProps {
    venue: {
        id: number;
        name: string;
        slug: string;
        address: string;
        city: string;
        description: string | null;
        facilities: string[];
        photo_url: string;
        rating: number | null;
        review_count: number;
        reviews: Array<{
            id: number;
            rating: number;
            comment: string | null;
            created_at: string | null;
            user_name: string | null;
        }>;
    };
    courts: Court[];
    selectedCourtId: number | null;
    selectedDate: string;
    dateChoices: Array<{ iso: string; day_short: string; date_short: string; full_label: string }>;
    initialSlots: Slot[];
    dayHours: { open_time: number; close_time: number; is_closed: boolean };
}

const rupiah = (value: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);

export default function VenueShow({
    venue,
    courts,
    selectedCourtId,
    selectedDate,
    dateChoices,
    initialSlots,
    dayHours,
    flash,
}: Props) {
    const form = useForm({
        court_id: selectedCourtId ?? '',
        date: selectedDate,
        hours: [] as number[],
    });

    useEffect(() => {
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
    }, [flash]);

    const selectedCourt = courts.find((court) => court.id === Number(form.data.court_id));
    const selectedSlots = useMemo(
        () => initialSlots.filter((slot) => form.data.hours.includes(slot.hour)),
        [initialSlots, form.data.hours],
    );
    const total = selectedSlots.reduce((sum, slot) => sum + slot.price, 0);

    const changeCourt = (courtId: number) => {
        form.setData('court_id', courtId);
        form.setData('hours', []);
        router.get(`/venues/${venue.slug}`, { court: courtId, date: selectedDate }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const changeDate = (date: string) => {
        form.setData('date', date);
        form.setData('hours', []);
        router.get(`/venues/${venue.slug}`, { court: selectedCourtId, date }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const toggleSlot = (slot: Slot) => {
        if (slot.state !== 'available') return;
        const hours = form.data.hours.includes(slot.hour)
            ? form.data.hours.filter((hour) => hour !== slot.hour)
            : [...form.data.hours, slot.hour].sort((a, b) => a - b);
        form.setData('hours', hours);
    };

    const submitBooking = () => {
        form.post('/bookings', {
            preserveScroll: true,
            onSuccess: () => form.reset('hours'),
        });
    };

    return (
        <PublicLayout>
            <Head title={venue.name} />
            <Toaster position="top-right" richColors />

            <section className="mx-auto max-w-7xl px-5 py-8 lg:px-8 lg:py-12">
                <Link href="/venues" className="text-sm font-bold text-[#657269] hover:text-[#16734c]">
                    ← Kembali ke daftar venue
                </Link>

                <div className="mt-5 grid overflow-hidden rounded-3xl border border-[#dfe6e1] bg-white lg:grid-cols-[1.15fr_.85fr]">
                    <div className="min-h-72 bg-[#e7ede8] lg:min-h-[420px]">
                        {venue.photo_url ? (
                            <img src={venue.photo_url} alt={venue.name} className="h-full w-full object-cover" />
                        ) : (
                            <div className="grid h-full place-items-center text-[#89968e]">
                                <MapPin className="size-10" />
                            </div>
                        )}
                    </div>
                    <div className="flex flex-col justify-end p-6 lg:p-9">
                        <div className="flex items-center gap-2 text-sm font-bold text-[#657269]">
                            <Star className="size-4 fill-[#f2bc4b] text-[#f2bc4b]" />
                            {venue.rating ?? 'Belum ada rating'}
                            {venue.review_count > 0 && <span>· {venue.review_count} ulasan</span>}
                        </div>
                        <h1 className="mt-3 font-[Manrope] text-3xl font-extrabold tracking-tight md:text-4xl">{venue.name}</h1>
                        <p className="mt-3 flex items-start gap-2 text-sm leading-6 text-[#657269]">
                            <MapPin className="mt-1 size-4 shrink-0" />
                            {venue.address}, {venue.city}
                        </p>
                        {venue.description && <p className="mt-5 text-sm leading-7 text-[#536159]">{venue.description}</p>}
                        {venue.facilities.length > 0 && (
                            <div className="mt-5 flex flex-wrap gap-2">
                                {venue.facilities.map((facility) => (
                                    <span key={facility} className="rounded-full border border-[#dfe6e1] bg-[#f4f7f5] px-3 py-1.5 text-xs font-bold text-[#536159]">
                                        {facility}
                                    </span>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
                    <div className="space-y-6">
                        <section className="rounded-2xl border border-[#dfe6e1] bg-white p-5 lg:p-6" aria-labelledby="court-title">
                            <h2 id="court-title" className="font-[Manrope] text-lg font-extrabold">Pilih lapangan</h2>
                            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                {courts.map((court) => (
                                    <button
                                        key={court.id}
                                        type="button"
                                        onClick={() => changeCourt(court.id)}
                                        className={`rounded-xl border p-4 text-left ${Number(form.data.court_id) === court.id ? 'border-[#16734c] bg-[#f1f7f3] ring-2 ring-[#16734c]/10' : 'border-[#dfe6e1] bg-white hover:border-[#aebdb3]'}`}
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <p className="font-bold">{court.name}</p>
                                                <p className="mt-1 text-xs text-[#657269]">{court.sport} · {court.floor_type}</p>
                                            </div>
                                            {Number(form.data.court_id) === court.id && (
                                                <span className="grid size-6 place-items-center rounded-full bg-[#16734c] text-white">
                                                    <Check className="size-3.5" />
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-3 text-sm font-extrabold">{rupiah(court.price_per_hour)} <span className="font-normal text-[#89968e]">/ jam</span></p>
                                    </button>
                                ))}
                            </div>
                        </section>

                        <section className="rounded-2xl border border-[#dfe6e1] bg-white p-5 lg:p-6" aria-labelledby="slot-title">
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <h2 id="slot-title" className="font-[Manrope] text-lg font-extrabold">Pilih jadwal</h2>
                                    <p className="mt-1 flex items-center gap-1.5 text-xs text-[#657269]">
                                        <Clock3 className="size-3.5" />
                                        {dayHours.is_closed ? 'Venue tutup' : `Operasional ${dayHours.open_time}:00–${dayHours.close_time}:00`}
                                    </p>
                                </div>
                                <CalendarDays className="size-5 text-[#16734c]" />
                            </div>

                            <div className="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-7">
                                {dateChoices.map((date) => (
                                    <button
                                        key={date.iso}
                                        type="button"
                                        onClick={() => changeDate(date.iso)}
                                        className={`rounded-xl border px-2 py-3 text-center ${form.data.date === date.iso ? 'border-[#16734c] bg-[#16734c] text-white' : 'border-[#dfe6e1] bg-[#f9fbfa] text-[#536159] hover:border-[#aebdb3]'}`}
                                    >
                                        <span className="block text-[10px] font-bold">{date.day_short}</span>
                                        <span className="mt-1 block text-xs font-extrabold">{date.date_short}</span>
                                    </button>
                                ))}
                            </div>

                            {dayHours.is_closed ? (
                                <div className="mt-5 rounded-xl bg-[#f4f7f5] py-10 text-center text-sm font-bold text-[#657269]">
                                    Venue tutup pada tanggal ini
                                </div>
                            ) : (
                                <div className="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                                    {initialSlots.map((slot) => {
                                        const active = form.data.hours.includes(slot.hour);
                                        const unavailable = slot.state !== 'available';
                                        return (
                                            <button
                                                key={slot.hour}
                                                type="button"
                                                onClick={() => toggleSlot(slot)}
                                                disabled={unavailable}
                                                title={slot.reason ?? slot.label}
                                                className={`min-h-20 rounded-xl border p-3 text-left ${active ? 'border-[#16734c] bg-[#16734c] text-white' : unavailable ? 'cursor-not-allowed border-[#edf1ee] bg-[#f1f4f2] text-[#a1aaa4]' : 'border-[#dfe6e1] bg-white text-[#17211b] hover:border-[#25885d]'}`}
                                            >
                                                <span className="block text-xs font-extrabold">{slot.label}</span>
                                                <span className={`mt-2 block text-[11px] ${active ? 'text-white/80' : 'text-[#657269]'}`}>{rupiah(slot.price)}</span>
                                                {slot.is_peak && <span className="mt-1 block text-[10px] font-bold">Peak</span>}
                                            </button>
                                        );
                                    })}
                                </div>
                            )}

                            {form.errors.hours && (
                                <p className="mt-3 text-sm font-semibold text-red-700" role="alert">{form.errors.hours}</p>
                            )}
                        </section>
                    </div>

                    <aside className="h-fit rounded-2xl border border-[#dfe6e1] bg-white p-5 lg:sticky lg:top-24">
                        <p className="text-xs font-extrabold uppercase tracking-[0.16em] text-[#16734c]">Ringkasan pesanan</p>
                        <h2 className="mt-2 font-[Manrope] text-xl font-extrabold">{selectedCourt?.name ?? 'Pilih lapangan'}</h2>
                        <p className="mt-2 text-sm text-[#657269]">{dateChoices.find((date) => date.iso === form.data.date)?.full_label ?? form.data.date}</p>

                        <div className="mt-5 border-y border-[#edf1ee] py-4">
                            {form.data.hours.length === 0 ? (
                                <p className="text-sm text-[#89968e]">Belum ada slot dipilih</p>
                            ) : (
                                <div className="space-y-2">
                                    {selectedSlots.map((slot) => (
                                        <div key={slot.hour} className="flex justify-between gap-3 text-sm">
                                            <span>{slot.label}</span>
                                            <span className="font-bold">{rupiah(slot.price)}</span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div className="mt-4 flex items-end justify-between gap-3">
                            <span className="text-sm font-bold text-[#657269]">Total</span>
                            <span className="font-[Manrope] text-2xl font-extrabold">{rupiah(total)}</span>
                        </div>

                        {form.errors.court_id && <p className="mt-3 text-sm text-red-700" role="alert">{form.errors.court_id}</p>}
                        {form.errors.date && <p className="mt-2 text-sm text-red-700" role="alert">{form.errors.date}</p>}

                        <button
                            type="button"
                            onClick={submitBooking}
                            disabled={form.processing || form.data.hours.length === 0}
                            className="mt-5 h-12 w-full rounded-xl bg-[#17211b] text-sm font-bold text-white hover:bg-[#16734c] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {form.processing ? 'Memproses…' : 'Pesan slot'}
                        </button>
                        {!form.data.hours.length && <p className="mt-3 text-center text-xs text-[#89968e]">Pilih minimal satu slot tersedia</p>}
                    </aside>
                </div>
            </section>
        </PublicLayout>
    );
}

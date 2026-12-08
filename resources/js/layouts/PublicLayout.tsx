import { Link, usePage } from '@inertiajs/react';
import { MapPin, Menu, UserRound } from 'lucide-react';
import { PropsWithChildren, useState } from 'react';
import { AuthProps } from '../types';

export default function PublicLayout({ children }: PropsWithChildren) {
    const { props } = usePage<AuthProps>();
    const [open, setOpen] = useState(false);

    return (
        <div className="min-h-screen bg-[#f4f7f5] text-[#17211b]">
            <header className="sticky top-0 z-40 border-b border-black/6 bg-[#f4f7f5]/95 backdrop-blur-xl">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-5 lg:px-8">
                    <Link href="/" className="flex items-center gap-2.5" aria-label="ArenaBook beranda">
                        <span className="grid size-9 place-items-center rounded-xl bg-[#16734c] text-sm font-extrabold text-white shadow-sm">
                            AB
                        </span>
                        <span className="font-[Manrope] text-lg font-extrabold tracking-tight">ArenaBook</span>
                    </Link>

                    <nav className="hidden items-center gap-7 text-sm font-semibold text-[#536159] md:flex" aria-label="Navigasi utama">
                        <Link href="/venues" className="hover:text-[#16734c]">Cari Venue</Link>
                        <Link href="/sparrings" className="hover:text-[#16734c]">Open Sparring</Link>
                    </nav>

                    <div className="hidden items-center gap-2 md:flex">
                        {props.auth.user ? (
                            <Link
                                href={props.auth.user.role === 'owner' ? '/owner/dashboard' : props.auth.user.role === 'admin' ? '/admin/dashboard' : '/player/workspace'}
                                className="flex items-center gap-2 rounded-xl border border-[#dfe6e1] bg-white px-3 py-2 text-sm font-bold shadow-sm"
                            >
                                <UserRound className="size-4" />
                                {props.auth.user.name}
                            </Link>
                        ) : (
                            <>
                                <Link href="/login" className="rounded-xl px-4 py-2 text-sm font-bold text-[#536159] hover:text-[#16734c]">
                                    Masuk
                                </Link>
                                <Link href="/register" className="rounded-xl bg-[#17211b] px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#16734c]">
                                    Daftar
                                </Link>
                            </>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={() => setOpen((value) => !value)}
                        className="grid size-10 place-items-center rounded-xl border border-[#dfe6e1] bg-white md:hidden"
                        aria-expanded={open}
                        aria-label="Buka menu"
                    >
                        <Menu className="size-5" />
                    </button>
                </div>

                {open && (
                    <nav className="border-t border-black/6 bg-white px-5 py-4 md:hidden" aria-label="Navigasi seluler">
                        <div className="grid gap-2">
                            <Link href="/venues" className="rounded-lg px-3 py-2.5 text-sm font-bold">Cari Venue</Link>
                            <Link href="/sparrings" className="rounded-lg px-3 py-2.5 text-sm font-bold">Open Sparring</Link>
                            {!props.auth.user && <Link href="/login" className="rounded-lg bg-[#17211b] px-3 py-2.5 text-sm font-bold text-white">Masuk</Link>}
                        </div>
                    </nav>
                )}
            </header>

            <main>{children}</main>

            <footer className="mt-16 border-t border-[#dfe6e1] bg-white">
                <div className="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-8 text-sm text-[#657269] md:flex-row md:items-center md:justify-between lg:px-8">
                    <div className="flex items-center gap-2">
                        <MapPin className="size-4" />
                        <span>ArenaBook · Reservasi lapangan olahraga</span>
                    </div>
                    <span>© {new Date().getFullYear()} ArenaBook</span>
                </div>
            </footer>
        </div>
    );
}

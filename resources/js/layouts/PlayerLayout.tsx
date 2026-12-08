import { Link, usePage } from '@inertiajs/react';
import { CalendarDays, LayoutDashboard, LogOut, Search, Swords } from 'lucide-react';
import { PropsWithChildren } from 'react';
import { AuthProps } from '../types';

export default function PlayerLayout({ children }: PropsWithChildren) {
    const { props } = usePage<AuthProps>();

    return (
        <div className="min-h-screen bg-[#f4f7f5] text-[#17211b]">
            <header className="sticky top-0 z-40 border-b border-[#dfe6e1] bg-white/95 backdrop-blur-xl">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-5 lg:px-8">
                    <Link href="/" className="flex items-center gap-2.5">
                        <span className="grid size-9 place-items-center rounded-xl bg-[#16734c] text-sm font-extrabold text-white">AB</span>
                        <span className="font-[Manrope] text-lg font-extrabold">ArenaBook</span>
                    </Link>
                    <nav className="hidden items-center gap-2 md:flex" aria-label="Navigasi pemain">
                        <Link href="/venues" className="rounded-lg px-3 py-2 text-sm font-bold text-[#657269] hover:bg-[#edf2ef] hover:text-[#17211b]">Cari Venue</Link>
                        <Link href="/sparrings" className="rounded-lg px-3 py-2 text-sm font-bold text-[#657269] hover:bg-[#edf2ef] hover:text-[#17211b]">Sparring</Link>
                        <Link href="/player/workspace" className="rounded-lg bg-[#edf2ef] px-3 py-2 text-sm font-bold">Workspace</Link>
                    </nav>
                    <form method="post" action="/logout">
                        <input type="hidden" name="_token" value={(document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? ''} />
                        <button type="submit" className="grid size-10 place-items-center rounded-xl border border-[#dfe6e1] bg-white" aria-label="Keluar">
                            <LogOut className="size-4" />
                        </button>
                    </form>
                </div>
            </header>

            <div className="mx-auto grid max-w-7xl gap-6 px-5 py-8 md:grid-cols-[220px_1fr] lg:px-8">
                <aside className="hidden md:block">
                    <div className="sticky top-24 space-y-2 rounded-2xl border border-[#dfe6e1] bg-white p-3">
                        <Link href="/player/workspace" className="flex items-center gap-3 rounded-xl bg-[#edf2ef] px-3 py-2.5 text-sm font-bold">
                            <LayoutDashboard className="size-4" /> Ringkasan
                        </Link>
                        <Link href="/venues" className="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold text-[#657269] hover:bg-[#f4f7f5]">
                            <Search className="size-4" /> Cari lapangan
                        </Link>
                        <Link href="/sparrings" className="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold text-[#657269] hover:bg-[#f4f7f5]">
                            <Swords className="size-4" /> Open Sparring
                        </Link>
                        <span className="mt-3 flex items-center gap-3 px-3 py-2.5 text-xs text-[#89968e]">
                            <CalendarDays className="size-4" /> {props.auth.user?.name}
                        </span>
                    </div>
                </aside>
                <main>{children}</main>
            </div>
        </div>
    );
}

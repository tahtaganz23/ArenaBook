import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

export default function AuthLayout({ children }: PropsWithChildren) {
    return (
        <div className="grid min-h-screen bg-[#f4f7f5] lg:grid-cols-[.95fr_1.05fr]">
            <aside className="hidden overflow-hidden bg-[#17211b] text-white lg:flex lg:flex-col lg:justify-between lg:p-10">
                <Link href="/" className="flex items-center gap-3">
                    <span className="grid size-10 place-items-center rounded-xl bg-[#25885d] text-sm font-extrabold">AB</span>
                    <span className="font-[Manrope] text-xl font-extrabold">ArenaBook</span>
                </Link>
                <div className="max-w-xl">
                    <p className="text-xs font-extrabold uppercase tracking-[0.18em] text-[#9fd1b7]">Olahraga, lebih teratur</p>
                    <h1 className="mt-4 font-[Manrope] text-5xl font-extrabold leading-[1.05]">Temukan arena. Amankan jadwal.</h1>
                    <p className="mt-5 max-w-lg text-base leading-7 text-white/70">Pemesanan lapangan dan pencarian lawan sparring dalam satu pengalaman yang cepat dan transparan.</p>
                </div>
                <p className="text-xs text-white/50">ArenaBook · Reservasi lapangan olahraga</p>
            </aside>
            <main className="flex items-center justify-center px-5 py-10">
                <div className="w-full max-w-md">
                    <div className="mb-8 flex items-center justify-between lg:hidden">
                        <Link href="/" className="flex items-center gap-2">
                            <span className="grid size-9 place-items-center rounded-xl bg-[#16734c] text-sm font-extrabold text-white">AB</span>
                            <span className="font-[Manrope] text-lg font-extrabold">ArenaBook</span>
                        </Link>
                    </div>
                    {children}
                </div>
            </main>
        </div>
    );
}

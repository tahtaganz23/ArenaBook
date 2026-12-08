import { ChartNoAxesCombined, CircleUserRound, Flag, LogOut, MapPinned } from 'lucide-react';
import { PropsWithChildren } from 'react';
import { route } from 'ziggy-js';

type AdminTab = 'stats' | 'venues' | 'users' | 'sparrings';

interface AdminLayoutProps extends PropsWithChildren {
    name: string;
    tab: AdminTab;
    pendingVenueCount: number;
    onTabChange: (tab: AdminTab) => void;
}

const navigation = [
    { key: 'stats', label: 'Ringkasan', icon: ChartNoAxesCombined },
    { key: 'venues', label: 'Persetujuan venue', icon: MapPinned },
    { key: 'users', label: 'Pengguna', icon: CircleUserRound },
    { key: 'sparrings', label: 'Moderasi sparring', icon: Flag },
] as const;

export default function AdminLayout({ name, tab, pendingVenueCount, onTabChange, children }: AdminLayoutProps) {
    return (
        <div className="min-h-screen bg-[#f4f7f5] text-[#17211b]">
            <header className="sticky top-0 z-30 border-b border-[#dfe6e1] bg-white/95 backdrop-blur-xl">
                <div className="mx-auto flex h-16 max-w-[1500px] items-center justify-between px-4 sm:px-6 lg:px-8">
                    <a href="/" className="flex items-center gap-2.5">
                        <span className="grid size-9 place-items-center rounded-xl bg-[#17211b] text-sm font-extrabold text-white">AB</span>
                        <span className="font-[Manrope] text-lg font-extrabold tracking-tight">ArenaBook</span>
                        <span className="hidden rounded-full bg-[#edf2ef] px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-[#536159] sm:inline-flex">Admin</span>
                    </a>
                    <div className="flex items-center gap-3">
                        <div className="hidden text-right sm:block">
                            <p className="text-[10px] font-extrabold uppercase tracking-[0.14em] text-[#89968e]">Administrasi</p>
                            <p className="max-w-48 truncate text-sm font-bold">{name}</p>
                        </div>
                        <form method="post" action={route('logout')}>
                            <input type="hidden" name="_token" value={(document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? ''} />
                            <button type="submit" className="grid size-10 place-items-center rounded-xl border border-[#dfe6e1] bg-white" aria-label="Keluar">
                                <LogOut className="size-4" />
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <div className="mx-auto grid max-w-[1500px] grid-cols-[minmax(0,1fr)] gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[230px_minmax(0,1fr)] lg:px-8 lg:py-8">
                <aside className="min-w-0">
                    <nav className="flex min-w-0 gap-2 overflow-x-auto rounded-2xl border border-[#dfe6e1] bg-white p-2 lg:sticky lg:top-24 lg:block lg:space-y-1" aria-label="Menu panel admin">
                        {navigation.map(({ key, label, icon: Icon }) => (
                            <button
                                key={key}
                                type="button"
                                onClick={() => onTabChange(key)}
                                aria-current={tab === key ? 'page' : undefined}
                                className={`flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-bold lg:w-full ${tab === key ? 'bg-[#17211b] text-white' : 'text-[#657269] hover:bg-[#f4f7f5] hover:text-[#17211b]'}`}
                            >
                                <Icon className="size-4" />
                                <span>{label}</span>
                                {key === 'venues' && pendingVenueCount > 0 && (
                                    <span className={`ml-auto rounded-full px-2 py-0.5 text-[10px] ${tab === key ? 'bg-white/15' : 'bg-amber-50 text-amber-800'}`}>
                                        {pendingVenueCount}
                                    </span>
                                )}
                            </button>
                        ))}
                    </nav>
                </aside>
                <main className="min-w-0">{children}</main>
            </div>
        </div>
    );
}

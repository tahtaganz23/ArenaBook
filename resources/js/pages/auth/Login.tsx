import { Head, Link, useForm } from '@inertiajs/react';
import { LogIn } from 'lucide-react';
import AuthLayout from '../../layouts/AuthLayout';

export default function Login() {
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/login');
    };

    return (
        <AuthLayout>
            <Head title="Masuk" />
            <div className="rounded-3xl border border-[#dfe6e1] bg-white p-6 shadow-[0_18px_50px_rgba(23,33,27,.07)] sm:p-8">
                <span className="grid size-11 place-items-center rounded-xl bg-[#edf2ef] text-[#16734c]"><LogIn className="size-5" /></span>
                <h1 className="mt-5 font-[Manrope] text-3xl font-extrabold">Masuk ke ArenaBook</h1>
                <p className="mt-2 text-sm text-[#657269]">Gunakan email dan kata sandi akun Anda.</p>

                <form onSubmit={submit} className="mt-7 space-y-4">
                    <label className="block">
                        <span className="mb-2 block text-xs font-bold text-[#536159]">Email</span>
                        <input
                            type="email"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            className="h-12 w-full rounded-xl border border-[#dfe6e1] px-3.5 text-sm outline-none focus:border-[#25885d]"
                            autoComplete="email"
                        />
                        {form.errors.email && <span className="mt-2 block text-xs font-semibold text-red-700">{form.errors.email}</span>}
                    </label>

                    <label className="block">
                        <span className="mb-2 block text-xs font-bold text-[#536159]">Kata sandi</span>
                        <input
                            type="password"
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            className="h-12 w-full rounded-xl border border-[#dfe6e1] px-3.5 text-sm outline-none focus:border-[#25885d]"
                            autoComplete="current-password"
                        />
                        {form.errors.password && <span className="mt-2 block text-xs font-semibold text-red-700">{form.errors.password}</span>}
                    </label>

                    <div className="flex items-center justify-between gap-4">
                        <label className="flex items-center gap-2 text-sm text-[#657269]">
                            <input type="checkbox" checked={form.data.remember} onChange={(event) => form.setData('remember', event.target.checked)} className="size-4 accent-[#16734c]" />
                            Ingat saya
                        </label>
                        <Link href="/forgot-password" className="text-sm font-bold text-[#16734c]">Lupa sandi?</Link>
                    </div>

                    <button type="submit" disabled={form.processing} className="h-12 w-full rounded-xl bg-[#17211b] text-sm font-bold text-white hover:bg-[#16734c] disabled:opacity-50">
                        {form.processing ? 'Memproses…' : 'Masuk'}
                    </button>
                </form>

                <p className="mt-6 text-center text-sm text-[#657269]">
                    Belum punya akun? <Link href="/register" className="font-bold text-[#16734c]">Daftar sekarang</Link>
                </p>
            </div>
        </AuthLayout>
    );
}

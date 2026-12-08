import { Head, Link, useForm } from '@inertiajs/react';
import { UserRoundPlus } from 'lucide-react';
import AuthLayout from '../../layouts/AuthLayout';

export default function Register() {
    const form = useForm({
        name: '',
        email: '',
        phone: '',
        role: 'player',
        password: '',
        password_confirmation: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/register');
    };

    return (
        <AuthLayout>
            <Head title="Daftar" />
            <div className="rounded-3xl border border-[#dfe6e1] bg-white p-6 shadow-[0_18px_50px_rgba(23,33,27,.07)] sm:p-8">
                <span className="grid size-11 place-items-center rounded-xl bg-[#edf2ef] text-[#16734c]"><UserRoundPlus className="size-5" /></span>
                <h1 className="mt-5 font-[Manrope] text-3xl font-extrabold">Daftar akun baru</h1>
                <p className="mt-2 text-sm text-[#657269]">Pilih peran yang sesuai dengan kebutuhan Anda.</p>

                <form onSubmit={submit} className="mt-7 space-y-4">
                    <label className="block">
                        <span className="mb-2 block text-xs font-bold text-[#536159]">Nama lengkap</span>
                        <input value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} className="h-12 w-full rounded-xl border border-[#dfe6e1] px-3.5 text-sm outline-none focus:border-[#25885d]" />
                        {form.errors.name && <span className="mt-2 block text-xs font-semibold text-red-700">{form.errors.name}</span>}
                    </label>
                    <label className="block">
                        <span className="mb-2 block text-xs font-bold text-[#536159]">Email</span>
                        <input type="email" value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} className="h-12 w-full rounded-xl border border-[#dfe6e1] px-3.5 text-sm outline-none focus:border-[#25885d]" />
                        {form.errors.email && <span className="mt-2 block text-xs font-semibold text-red-700">{form.errors.email}</span>}
                    </label>
                    <label className="block">
                        <span className="mb-2 block text-xs font-bold text-[#536159]">Nomor HP</span>
                        <input value={form.data.phone} onChange={(event) => form.setData('phone', event.target.value)} className="h-12 w-full rounded-xl border border-[#dfe6e1] px-3.5 text-sm outline-none focus:border-[#25885d]" />
                        {form.errors.phone && <span className="mt-2 block text-xs font-semibold text-red-700">{form.errors.phone}</span>}
                    </label>

                    <fieldset>
                        <legend className="mb-2 text-xs font-bold text-[#536159]">Daftar sebagai</legend>
                        <div className="grid grid-cols-2 gap-2">
                            {[
                                ['player', 'Pemain'],
                                ['owner', 'Pemilik Venue'],
                            ].map(([value, label]) => (
                                <label key={value} className={`cursor-pointer rounded-xl border p-3 text-sm font-bold ${form.data.role === value ? 'border-[#16734c] bg-[#edf7f1] text-[#16734c]' : 'border-[#dfe6e1]'}`}>
                                    <input type="radio" name="role" value={value} checked={form.data.role === value} onChange={() => form.setData('role', value)} className="sr-only" />
                                    {label}
                                </label>
                            ))}
                        </div>
                        {form.errors.role && <span className="mt-2 block text-xs font-semibold text-red-700">{form.errors.role}</span>}
                    </fieldset>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="block">
                            <span className="mb-2 block text-xs font-bold text-[#536159]">Kata sandi</span>
                            <input type="password" value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} className="h-12 w-full rounded-xl border border-[#dfe6e1] px-3.5 text-sm outline-none focus:border-[#25885d]" />
                        </label>
                        <label className="block">
                            <span className="mb-2 block text-xs font-bold text-[#536159]">Ulangi sandi</span>
                            <input type="password" value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} className="h-12 w-full rounded-xl border border-[#dfe6e1] px-3.5 text-sm outline-none focus:border-[#25885d]" />
                        </label>
                    </div>
                    {form.errors.password && <span className="-mt-2 block text-xs font-semibold text-red-700">{form.errors.password}</span>}

                    <button type="submit" disabled={form.processing} className="h-12 w-full rounded-xl bg-[#17211b] text-sm font-bold text-white hover:bg-[#16734c] disabled:opacity-50">
                        {form.processing ? 'Memproses…' : 'Buat akun'}
                    </button>
                </form>

                <p className="mt-6 text-center text-sm text-[#657269]">
                    Sudah punya akun? <Link href="/login" className="font-bold text-[#16734c]">Masuk</Link>
                </p>
            </div>
        </AuthLayout>
    );
}

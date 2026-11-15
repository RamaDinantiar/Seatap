import { Link, useForm } from '@inertiajs/react';
import { Checkbox } from '@/components/ui/checkbox';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/shared/field';
import { Divider, GoogleButton, PasswordInput } from '@/components/shared/password-input';
import AuthSplitLayout from '@/layouts/auth-split-layout';

/** Halaman Masuk (Figma "MASUK", teks direvisi sesuai UI/UX Brief 10.2). */
export default function Login({ status, demo }: { status?: string; demo?: boolean }) {
    const form = useForm({ login: '', password: '', remember: false });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthSplitLayout title="Masuk">
            <div className="mx-auto w-full max-w-[517px]">
                <div className="text-center">
                    <h1 className="text-[28px] leading-tight font-semibold tracking-[-0.03em] md:text-[38px] short:md:text-[28px]">Masuk ke Seatap</h1>
                    <p className="mt-3 text-sm font-semibold">Masuk untuk melihat tagihan, kamar, atau dashboard kos Anda.</p>
                </div>

                {status && <p className="mt-6 rounded-xl bg-success-bg px-4 py-3 text-sm font-medium text-success">{status}</p>}

                <form onSubmit={submit} className="mt-7 grid gap-4 short:mt-5 short:gap-3" noValidate>
                    <Field label="Email atau nomor WhatsApp" htmlFor="login" error={form.errors.login}>
                        <Input
                            id="login"
                            autoComplete="username"
                            autoFocus
                            placeholder="nama@email.com atau 08123456789"
                            value={form.data.login}
                            onChange={(e) => form.setData('login', e.target.value)}
                            aria-invalid={!!form.errors.login}
                        />
                    </Field>
                    <Field label="Kata Sandi" htmlFor="password" error={form.errors.password}>
                        <PasswordInput
                            id="password"
                            autoComplete="current-password"
                            placeholder="Masukkan kata sandi Anda"
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            aria-invalid={!!form.errors.password}
                        />
                    </Field>
                    <div className="flex items-center justify-between">
                        <label className="flex items-center gap-2.5 text-sm font-semibold">
                            <Checkbox checked={form.data.remember} onCheckedChange={(v) => form.setData('remember', v === true)} />
                            Ingat saya di perangkat ini
                        </label>
                        <Link href="/lupa-kata-sandi" className="inline-flex min-h-10 items-center text-sm font-semibold text-ink-2 hover:text-ink">
                            Lupa kata sandi?
                        </Link>
                    </div>
                    <Button type="submit" size="lg" className="mt-1 h-14 rounded-xl font-display text-[22px] font-medium short:h-11 short:text-lg" loading={form.processing}>
                        Masuk
                    </Button>
                </form>

                <div className="mt-5 grid gap-3 short:mt-4">
                    <Divider label="atau" />
                    <GoogleButton label="Masuk dengan Google" />
                </div>

                <p className="mt-4 text-center text-sm">
                    Belum punya akun?{' '}
                    <Link href="/daftar" className="font-semibold hover:underline">
                        Daftar di sini
                    </Link>
                </p>

                {demo && (
                    <div className="mt-5 rounded-xl bg-ice p-3.5 text-xs text-ink-2 short:mt-3 short:p-3">
                        <p className="font-semibold text-ink">Akun demo</p>
                        <p className="mt-1">Pemilik: sri@seatap.test · Penghuni: dimas@seatap.test · Pencari: rina@seatap.test</p>
                        <p>Kata sandi semua akun: password1</p>
                    </div>
                )}
            </div>
        </AuthSplitLayout>
    );
}

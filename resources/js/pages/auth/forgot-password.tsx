import { Link, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/shared/field';
import AuthSplitLayout from '@/layouts/auth-split-layout';

export default function ForgotPassword({ status }: { status?: string }) {
    const form = useForm({ email: '' });

    return (
        <AuthSplitLayout title="Lupa kata sandi">
            <div className="mx-auto w-full max-w-[517px]">
                <h1 className="text-center text-[32px] font-semibold tracking-[-0.03em] md:text-[38px]">Lupa kata sandi?</h1>
                <p className="mt-3 text-center text-sm text-ink-2">Masukkan email akun Anda. Kami akan mengirim link untuk membuat kata sandi baru.</p>
                {status && (
                    <p className="mt-6 rounded-xl bg-success-bg px-4 py-3 text-sm font-medium text-success">Jika data ini terdaftar, link atur ulang kata sandi akan dikirim.</p>
                )}
                <form
                    className="mt-8 grid gap-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/forgot-password');
                    }}
                >
                    <Field label="Email" htmlFor="email" error={form.errors.email}>
                        <Input
                            id="email"
                            type="email"
                            autoComplete="email"
                            placeholder="nama@email.com"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                        />
                    </Field>
                    <Button type="submit" size="lg" className="h-14 rounded-xl font-display text-[22px] font-medium short:h-11 short:text-lg" loading={form.processing}>
                        Kirim link
                    </Button>
                </form>
                <p className="mt-6 text-center text-sm">
                    Ingat kata sandi?{' '}
                    <Link href="/masuk" className="font-semibold hover:underline">
                        Masuk
                    </Link>
                </p>
            </div>
        </AuthSplitLayout>
    );
}

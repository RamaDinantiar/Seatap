import { useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/shared/field';
import { PasswordInput } from '@/components/shared/password-input';
import { PasswordStrength } from '@/components/shared/password-strength';
import AuthSplitLayout from '@/layouts/auth-split-layout';

export default function ResetPassword({ email, token }: { email: string; token: string }) {
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    return (
        <AuthSplitLayout title="Atur ulang kata sandi">
            <div className="mx-auto w-full max-w-[517px]">
                <h1 className="text-center text-[32px] font-semibold tracking-[-0.03em]">Buat kata sandi baru</h1>
                <form
                    className="mt-8 grid gap-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/reset-password');
                    }}
                >
                    <Field label="Email" error={form.errors.email}>
                        <Input value={form.data.email} readOnly />
                    </Field>
                    <Field label="Kata sandi baru" error={form.errors.password}>
                        <PasswordInput value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} autoComplete="new-password" />
                    </Field>
                    <PasswordStrength value={form.data.password} className="-mt-2" />
                    <Field label="Konfirmasi kata sandi">
                        <PasswordInput
                            value={form.data.password_confirmation}
                            onChange={(e) => form.setData('password_confirmation', e.target.value)}
                            autoComplete="new-password"
                        />
                    </Field>
                    <Button type="submit" size="lg" className="h-14 rounded-xl font-display text-[22px] font-medium short:h-11 short:text-lg" loading={form.processing}>
                        Simpan kata sandi
                    </Button>
                </form>
            </div>
        </AuthSplitLayout>
    );
}

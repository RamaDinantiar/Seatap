import { useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/shared/field';
import { PasswordInput } from '@/components/shared/password-input';
import AuthSplitLayout from '@/layouts/auth-split-layout';

export default function ConfirmPassword() {
    const form = useForm({ password: '' });

    return (
        <AuthSplitLayout title="Konfirmasi kata sandi">
            <div className="mx-auto w-full max-w-[517px]">
                <h1 className="text-center text-[32px] font-semibold tracking-[-0.03em]">Konfirmasi kata sandi</h1>
                <p className="mt-3 text-center text-sm text-ink-2">Demi keamanan, masukkan kembali kata sandi Anda.</p>
                <form
                    className="mt-8 grid gap-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/user/confirm-password');
                    }}
                >
                    <Field label="Kata sandi" error={form.errors.password}>
                        <PasswordInput value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} autoComplete="current-password" />
                    </Field>
                    <Button type="submit" size="lg" loading={form.processing}>
                        Konfirmasi
                    </Button>
                </form>
            </div>
        </AuthSplitLayout>
    );
}

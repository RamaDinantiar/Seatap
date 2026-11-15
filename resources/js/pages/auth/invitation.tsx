import { Link, useForm } from '@inertiajs/react';
import { Field } from '@/components/shared/field';
import { PasswordInput } from '@/components/shared/password-input';
import { PasswordStrength } from '@/components/shared/password-strength';
import { Button } from '@/components/ui/button';
import AuthSplitLayout from '@/layouts/auth-split-layout';
import { date } from '@/lib/format';

type Props = {
    token: string;
    state: 'aktif' | 'sudah_aktif' | 'kedaluwarsa' | 'tidak_ditemukan';
    invitation: { name: string; phone_masked: string; property: string; room: string; start_date: string } | null;
};

const MESSAGES: Record<Exclude<Props['state'], 'aktif'>, { title: string; body: string }> = {
    sudah_aktif: { title: 'Akun sudah aktif', body: 'Undangan ini sudah dipakai. Silakan masuk dengan nomor WhatsApp dan kata sandi Anda.' },
    kedaluwarsa: { title: 'Link undangan kedaluwarsa', body: 'Link ini sudah lebih dari 7 hari atau sudah diganti. Minta pemilik kos mengirim ulang undangan.' },
    tidak_ditemukan: { title: 'Link tidak valid', body: 'Periksa kembali link dari WhatsApp, atau minta pemilik kos mengirim ulang undangan.' },
};

/** Aktivasi akun penghuni yang ditambahkan pemilik (PRD AUTH-04 KP2). */
export default function Invitation({ token, state, invitation }: Props) {
    const form = useForm({ password: '', password_confirmation: '', terms: false });

    if (state !== 'aktif' || !invitation) {
        const m = MESSAGES[state === 'aktif' ? 'tidak_ditemukan' : state];

        return (
            <AuthSplitLayout title={m.title}>
                <div className="mx-auto w-full max-w-[517px] text-center">
                    <h1 className="text-[32px] font-semibold tracking-[-0.03em]">{m.title}</h1>
                    <p className="mt-3 text-[15px] text-ink-2">{m.body}</p>
                    <Button asChild size="lg" className="mt-8 h-14 w-full rounded-xl font-display text-[22px] font-medium short:h-11 short:text-lg">
                        <Link href="/masuk">Masuk</Link>
                    </Button>
                </div>
            </AuthSplitLayout>
        );
    }

    return (
        <AuthSplitLayout
            title="Aktifkan akun penghuni"
            headline="Bayar sewa dan laporkan keluhan dari satu tempat."
            subline="Pemilik kos Anda sudah memakai Seatap. Aktifkan akun untuk melihat tagihan dan membayar online."
        >
            <div className="mx-auto w-full max-w-[517px]">
                <h1 className="text-center text-[32px] font-semibold tracking-[-0.03em]">Halo, {invitation.name.split(' ')[0]}</h1>
                <p className="mt-2 text-center text-[15px] text-ink-2">Anda terdaftar sebagai penghuni di kos berikut.</p>

                <dl className="mt-6 grid grid-cols-2 gap-4 rounded-2xl bg-surface p-5 short:mt-4 short:p-4">
                    <div className="col-span-2">
                        <dt className="text-[13px] text-ink-2">Kos</dt>
                        <dd className="font-semibold">{invitation.property}</dd>
                    </div>
                    <div>
                        <dt className="text-[13px] text-ink-2">Kamar</dt>
                        <dd className="font-semibold">{invitation.room}</dd>
                    </div>
                    <div>
                        <dt className="text-[13px] text-ink-2">Mulai sewa</dt>
                        <dd className="font-semibold">{date(invitation.start_date)}</dd>
                    </div>
                </dl>

                <form
                    className="mt-6 grid gap-5 short:mt-4 short:gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/undangan/${token}`);
                    }}
                >
                    <p className="text-sm text-ink-2">
                        Buat kata sandi untuk masuk dengan nomor <span className="font-semibold text-ink">{invitation.phone_masked}</span>.
                    </p>
                    <Field label="Kata sandi" error={form.errors.password}>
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
                    <div>
                        <label className="flex items-start gap-2.5 text-[13px] leading-snug text-ink-2">
                            <input
                                type="checkbox"
                                checked={form.data.terms}
                                onChange={(e) => form.setData('terms', e.target.checked)}
                                aria-invalid={!!form.errors.terms}
                                className="mt-0.5 size-4 shrink-0 accent-charcoal"
                            />
                            <span>
                                Saya menyetujui{' '}
                                <Link href="/syarat-ketentuan" className="font-semibold text-ink underline" target="_blank">
                                    Syarat & Ketentuan
                                </Link>{' '}
                                dan{' '}
                                <Link href="/kebijakan-privasi" className="font-semibold text-ink underline" target="_blank">
                                    Kebijakan Privasi
                                </Link>{' '}
                                Seatap.
                            </span>
                        </label>
                        {form.errors.terms && (
                            <p className="mt-1.5 text-[13px] text-danger" role="alert">
                                {form.errors.terms}
                            </p>
                        )}
                    </div>
                    <Button type="submit" size="lg" className="h-14 rounded-xl font-display text-[22px] font-medium short:h-11 short:text-lg" loading={form.processing}>
                        Aktifkan akun
                    </Button>
                </form>
            </div>
        </AuthSplitLayout>
    );
}

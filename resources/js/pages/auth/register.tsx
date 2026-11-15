import { Link, useForm } from '@inertiajs/react';
import { UserSearch } from 'lucide-react';
import { OwnerIcon } from '@/components/icons/owner-icon';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Stepper } from '@/components/onboarding/stepper';
import { Field } from '@/components/shared/field';
import { Divider, GoogleButton, PasswordInput } from '@/components/shared/password-input';
import AuthSplitLayout from '@/layouts/auth-split-layout';
import { cn } from '@/lib/utils';

/** Halaman Buat Akun (Figma "DAFTAR", teks direvisi sesuai UI/UX Brief 10.3). */
export default function Register({ role }: { role: 'penyewa' | 'pemilik' }) {
    const form = useForm({ account_type: role, name: '', contact: '', password: '', password_confirmation: '', terms: false });
    const owner = form.data.account_type === 'pemilik';

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/register', { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <AuthSplitLayout
            title="Buat akun"
            headline={owner ? 'Kelola kamar, tagihan, dan pemasukan kos dalam satu dashboard.' : undefined}
            subline={owner ? 'Gratis selama masa awal. Penghuni membayar online, status tagihan berubah otomatis.' : undefined}
        >
            <div className="mx-auto w-full max-w-[517px]">
                <div className="text-center">
                    <h1 className="text-[28px] leading-tight font-semibold tracking-[-0.03em] md:text-[38px] short:md:text-[28px]">Buat Akun Seatap</h1>
                    <p className="mt-2 text-sm font-semibold">Pilih peran Anda untuk mulai mencari atau mengelola kos.</p>
                </div>
                <Stepper steps={owner ? ['Buat akun', 'Data usaha'] : ['Buat akun', 'Kebutuhan kos', 'Profil']} current={0} compact className="mt-3" />

                <form onSubmit={submit} className="mt-4 grid gap-3 short:mt-3 short:gap-2.5" noValidate>
                    <div>
                        <div className="relative grid grid-cols-2 gap-1 rounded-xl bg-charcoal p-1" role="radiogroup" aria-label="Peran">
                            {/* Pil putih yang meluncur ke peran terpilih (sama seperti tab tipe kos di beranda). */}
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'absolute inset-y-1 left-1 w-[calc(50%-6px)] rounded-lg bg-smoke shadow-[0_2px_8px_rgba(0,0,0,0.18)] transition-[translate] duration-500 ease-[cubic-bezier(0.65,0,0.35,1)]',
                                    owner && 'translate-x-[calc(100%+4px)]',
                                )}
                            />
                            {(
                                [
                                    ['penyewa', 'Pencari Kos', UserSearch],
                                    ['pemilik', 'Pemilik Kos', OwnerIcon],
                                ] as const
                            ).map(([value, label, Icon]) => (
                                <button
                                    key={value}
                                    type="button"
                                    role="radio"
                                    aria-checked={form.data.account_type === value}
                                    onClick={() => form.setData('account_type', value)}
                                    className={cn(
                                        'relative z-10 flex h-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition-colors duration-500 ease-[cubic-bezier(0.65,0,0.35,1)] short:h-10',
                                        form.data.account_type === value ? 'text-ink' : 'text-smoke hover:text-white/70',
                                    )}
                                >
                                    <Icon className="size-4" strokeWidth={1.75} />
                                    {label}
                                </button>
                            ))}
                        </div>
                        {!owner && (
                            <p className="mt-1.5 text-xs text-ink-2 short:mt-1 short:leading-snug tiny:hidden">
                                Penghuni yang ditambahkan oleh pemilik kos tidak perlu mendaftar. Gunakan link undangan dari WhatsApp.
                            </p>
                        )}
                    </div>

                    <Field label="Nama Lengkap" htmlFor="name" error={form.errors.name}>
                        <Input
                            id="name"
                            autoComplete="name"
                            placeholder="cth: Rizky Ramadhan"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            aria-invalid={!!form.errors.name}
                        />
                    </Field>
                    <Field label="Email atau Nomor WhatsApp" htmlFor="contact" error={form.errors.contact}>
                        <Input
                            id="contact"
                            autoComplete="email"
                            placeholder="nama@email.com atau 08123456789"
                            value={form.data.contact}
                            onChange={(e) => form.setData('contact', e.target.value)}
                            aria-invalid={!!form.errors.contact}
                        />
                    </Field>
                    <Field
                        label="Kata Sandi"
                        htmlFor="password"
                        hint={<span className="tiny:hidden">Minimal 8 karakter, berisi huruf dan angka.</span>}
                        error={form.errors.password}
                    >
                        <PasswordInput
                            id="password"
                            autoComplete="new-password"
                            placeholder="Masukkan kata sandi Anda"
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            aria-invalid={!!form.errors.password}
                        />
                    </Field>
                    <Field label="Konfirmasi Kata Sandi" htmlFor="password_confirmation" error={form.errors.password_confirmation}>
                        <PasswordInput
                            id="password_confirmation"
                            autoComplete="new-password"
                            placeholder="Konfirmasi kata sandi Anda"
                            value={form.data.password_confirmation}
                            onChange={(e) => form.setData('password_confirmation', e.target.value)}
                        />
                    </Field>
                    {/* Persetujuan eksplisit yang dicatat beserta versi dokumen (UU PDP Pasal 20 & 22). */}
                    <div>
                        <label className="flex items-start gap-2.5 text-[13px] leading-snug text-ink-2">
                            <input
                                type="checkbox"
                                name="terms"
                                checked={form.data.terms}
                                onChange={(e) => form.setData('terms', e.target.checked)}
                                aria-invalid={!!form.errors.terms}
                                aria-describedby={form.errors.terms ? 'terms-error' : undefined}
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
                            <p id="terms-error" className="mt-1.5 text-[13px] text-danger" role="alert">
                                {form.errors.terms}
                            </p>
                        )}
                    </div>
                    <Button type="submit" size="lg" className="mt-2 h-14 rounded-xl font-display text-[22px] font-medium short:h-11 short:text-lg" loading={form.processing}>
                        Daftar dan lanjut
                    </Button>
                </form>

                <div className="mt-4 grid gap-3 short:mt-3 short:gap-2.5">
                    <div className="tiny:hidden">
                        <Divider label="Atau daftar dengan" />
                    </div>
                    <GoogleButton label="Google" />
                </div>

                <p className="mt-3 text-center text-sm">
                    Sudah punya akun?{' '}
                    <Link href="/masuk" className="font-semibold hover:underline">
                        Masuk
                    </Link>
                </p>
                <p className="mt-2 text-center text-xs text-ink-2">
                    Daftar lewat Google juga berarti Anda menyetujui{' '}
                    <Link href="/syarat-ketentuan" className="underline">
                        Syarat & Ketentuan
                    </Link>{' '}
                    serta{' '}
                    <Link href="/kebijakan-privasi" className="underline">
                        Kebijakan Privasi
                    </Link>{' '}
                    Seatap.
                </p>
            </div>
        </AuthSplitLayout>
    );
}

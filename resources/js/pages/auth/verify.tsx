import { Link, router } from '@inertiajs/react';
import { Mail, MessageCircle } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { OtpInput, type OtpStatus } from '@/components/ui/otp-input';
import AuthSplitLayout from '@/layouts/auth-split-layout';

/** Waktu animasi "Terverifikasi" diputar sebelum pindah ke halaman masuk. */
const SUCCESS_HOLD_MS = 1900;

interface Props {
    channel: 'email' | 'whatsapp';
    destination: string;
    length: number;
    verified: boolean;
    demoCode: string | null;
}

/** Verifikasi OTP setelah daftar: kode dikirim ke email atau WhatsApp yang didaftarkan, lalu lanjut ke halaman masuk. */
export default function Verify({ channel, destination, length, verified, demoCode }: Props) {
    const [value, setValue] = useState('');
    const [status, setStatus] = useState<OtpStatus>(verified ? 'success' : 'idle');
    const [message, setMessage] = useState('Kode tidak sesuai. Coba lagi.');
    const email = channel === 'email';
    const Icon = email ? Mail : MessageCircle;

    // Server menandai akun terverifikasi: mainkan animasinya, lalu menuju halaman masuk.
    useEffect(() => {
        if (!verified) return;
        setStatus('success');
        const t = window.setTimeout(() => router.visit('/masuk'), SUCCESS_HOLD_MS);
        return () => clearTimeout(t);
    }, [verified]);

    const verify = (code: string) => {
        setStatus('verifying');
        router.post(
            '/verifikasi',
            { code },
            {
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    setMessage(errors.code ?? 'Kode tidak sesuai. Coba lagi.');
                    setStatus('error');
                },
            },
        );
    };

    const resend = () =>
        router.post('/verifikasi/kirim-ulang', {}, { preserveScroll: true, preserveState: true, onError: (errors) => errors.resend && toast.error(errors.resend) });

    return (
        <AuthSplitLayout title="Verifikasi akun">
            <div className="mx-auto w-full max-w-[517px]">
                <div className="flex flex-col items-center text-center">
                    <span className="grid size-14 place-items-center rounded-2xl border border-line bg-ice text-ink-2" aria-hidden="true">
                        <Icon className="size-7" strokeWidth={1.6} />
                    </span>
                    <h1 className="mt-5 text-[28px] leading-tight font-semibold tracking-[-0.03em] md:text-[38px] short:md:text-[28px]">
                        {email ? 'Cek email Anda' : 'Cek WhatsApp Anda'}
                    </h1>
                    <p className="mt-3 text-sm font-semibold break-words">
                        Kami mengirim kode {length} digit ke <span className="text-ink">{destination}</span>
                    </p>
                    <p className="mt-1 text-[13px] text-ink-2">Masukkan kode untuk memastikan akun ini milik Anda sebelum masuk.</p>
                </div>

                <div className="mt-8 short:mt-5">
                    <OtpInput
                        length={length}
                        separator
                        align="center"
                        autoFocus
                        value={value}
                        status={status}
                        errorMessage={message}
                        successLabel="Terverifikasi"
                        onChange={(code) => {
                            setValue(code);
                            if (status === 'error' && code) setStatus('idle');
                        }}
                        onComplete={verify}
                        onResend={resend}
                        resendIn={30}
                    />
                </div>

                <p className="mt-8 text-center text-sm short:mt-5">
                    Salah {email ? 'email' : 'nomor'}?{' '}
                    <Link href="/daftar" className="font-semibold hover:underline">
                        Daftar ulang
                    </Link>
                    <span className="mx-2 text-ink-2" aria-hidden="true">
                        ·
                    </span>
                    <Link href="/masuk" className="font-semibold hover:underline">
                        Ke halaman masuk
                    </Link>
                </p>

                {demoCode && (
                    <div className="mt-6 rounded-xl bg-ice p-3.5 text-xs text-ink-2 short:mt-4 short:p-3">
                        <p className="font-semibold text-ink">Mode pengembangan</p>
                        <p className="mt-1">
                            Pengiriman {email ? 'email' : 'WhatsApp'} belum tersambung. Kode untuk uji coba: <span className="font-semibold text-ink tabular-nums">{demoCode}</span>
                        </p>
                    </div>
                )}
            </div>
        </AuthSplitLayout>
    );
}

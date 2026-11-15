import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Logo } from '@/components/brand/logo';
import { BusinessForm, PreferencesForm, type Preferences, TenantProfileForm } from '@/components/onboarding/forms';
import { Stepper } from '@/components/onboarding/stepper';
import { Button } from '@/components/ui/button';

type Option = { value: string; label: string };

type TenantProps = {
    role: 'penyewa';
    preferences: Preferences | null;
    profile: { gender: string | null; occupation: string | null; institution: string | null; emergency_contact_name: string | null; emergency_contact_phone: string | null };
    facilityOptions: { id: number; name: string }[];
    genders: Option[];
    occupations: Option[];
};

type OwnerProps = {
    role: 'pemilik';
    business: { business_name: string | null; city: string | null; expected_properties: string | null };
    propertyCounts: Record<string, string>;
};

/**
 * Langkah lanjutan pendaftaran (langkah 1 = Buat akun, sudah selesai). Setiap langkah disimpan sendiri dan boleh
 * dilewati, jadi berhenti di tengah tidak menghilangkan akun maupun data yang sudah diisi.
 */
export default function Onboarding(props: TenantProps | OwnerProps) {
    const tenant = props.role === 'penyewa';
    const steps = tenant ? ['Buat akun', 'Kebutuhan kos', 'Profil'] : ['Buat akun', 'Data usaha'];
    const [step, setStep] = useState(1);
    const last = step === steps.length - 1;

    const finish = () => router.post('/mulai/selesai');
    const next = () => (last ? finish() : setStep((s) => s + 1));

    const actions = (
        <>
            {step > 1 && (
                <Button type="button" variant="ghost" onClick={() => setStep((s) => s - 1)}>
                    Kembali
                </Button>
            )}
            <Button type="button" variant="outline" onClick={next}>
                Lewati dulu
            </Button>
        </>
    );
    const submitLabel = last ? 'Simpan dan selesai' : 'Simpan dan lanjut';

    return (
        <div className="min-h-dvh bg-smoke">
            <Head title="Lengkapi data" />
            <header className="mx-auto flex max-w-2xl items-center justify-between px-4 py-5">
                <Link href="/" aria-label="Seatap">
                    <Logo />
                </Link>
                <button
                    type="button"
                    onClick={finish}
                    className="inline-flex min-h-10 items-center px-1 text-sm font-semibold text-ink-2 underline-offset-2 hover:text-ink hover:underline"
                >
                    Lewati semua
                </button>
            </header>

            <main className="mx-auto max-w-2xl px-4 pb-16">
                <Stepper steps={steps} current={step} className="mb-6" />

                <div className="rounded-3xl bg-surface p-5 shadow-sm md:p-8">
                    {props.role === 'penyewa' && step === 1 && (
                        <>
                            <h1 className="text-[26px] leading-tight font-semibold md:text-[30px]">Kos seperti apa yang Anda cari?</h1>
                            <p className="mt-1.5 mb-6 text-[15px] text-ink-2">Seatap memakai ini untuk menampilkan kos yang cocok. Semua isian opsional dan bisa diubah nanti.</p>
                            <PreferencesForm
                                initial={props.preferences}
                                facilities={props.facilityOptions}
                                url="/mulai/preferensi"
                                submitLabel={submitLabel}
                                onSaved={next}
                                actions={actions}
                            />
                        </>
                    )}
                    {props.role === 'penyewa' && step === 2 && (
                        <>
                            <h1 className="text-[26px] leading-tight font-semibold md:text-[30px]">Sedikit tentang Anda</h1>
                            <p className="mt-1.5 mb-6 text-[15px] text-ink-2">Dengan profil lengkap, mengajukan sewa nanti tinggal satu langkah.</p>
                            <TenantProfileForm
                                initial={props.profile}
                                genders={props.genders}
                                occupations={props.occupations}
                                url="/mulai/profil"
                                submitLabel={submitLabel}
                                onSaved={next}
                                actions={actions}
                            />
                        </>
                    )}
                    {props.role === 'pemilik' && step === 1 && (
                        <>
                            <h1 className="text-[26px] leading-tight font-semibold md:text-[30px]">Ceritakan tentang kos Anda</h1>
                            <p className="mt-1.5 mb-6 text-[15px] text-ink-2">Setelah ini Anda bisa langsung menambah properti pertama di dashboard.</p>
                            <BusinessForm
                                initial={props.business}
                                propertyCounts={props.propertyCounts}
                                url="/mulai/usaha"
                                submitLabel={submitLabel}
                                onSaved={next}
                                actions={actions}
                            />
                        </>
                    )}
                </div>
            </main>
        </div>
    );
}

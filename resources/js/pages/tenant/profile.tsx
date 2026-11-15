import { Head, useForm } from '@inertiajs/react';
import { DataPrivacyPanel, type PrivacyInfo } from '@/components/account/data-privacy-panel';
import { PreferencesForm, type Preferences } from '@/components/onboarding/forms';
import { Field } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Input, NativeSelect } from '@/components/ui/input';
import type { Option } from '@/types';

type Profile = {
    name: string;
    email: string | null;
    phone: string | null;
    gender: string | null;
    occupation: string | null;
    institution: string | null;
    emergency_contact_name: string | null;
    emergency_contact_phone: string | null;
};

export default function TenantProfile({
    profile,
    genders,
    occupations,
    preferences,
    facilityOptions,
    privacy,
}: {
    profile: Profile;
    genders: Option[];
    occupations: Option[];
    preferences: Preferences | null;
    facilityOptions: { id: number; name: string }[];
    privacy: PrivacyInfo;
}) {
    const form = useForm({
        name: profile.name,
        gender: profile.gender ?? '',
        occupation: profile.occupation ?? '',
        institution: profile.institution ?? '',
        emergency_contact_name: profile.emergency_contact_name ?? '',
        emergency_contact_phone: profile.emergency_contact_phone ?? '',
    });

    return (
        <>
            <Head title="Profil" />
            <h1 className="text-[28px] font-semibold">Profil</h1>
            <form
                className="mt-5 grid max-w-xl gap-5 rounded-2xl bg-surface p-5 md:p-6"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put('/akun/profil', { preserveScroll: true });
                }}
            >
                <Field label="Nama sesuai identitas" error={form.errors.name}>
                    <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Email">
                        <Input value={profile.email ?? '–'} disabled />
                    </Field>
                    <Field label="Nomor WhatsApp">
                        <Input value={profile.phone ?? '–'} disabled />
                    </Field>
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Jenis kelamin" error={form.errors.gender}>
                        <NativeSelect value={form.data.gender} onChange={(e) => form.setData('gender', e.target.value)}>
                            <option value="">Pilih</option>
                            {genders.map((g) => (
                                <option key={g.value} value={g.value}>
                                    {g.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field label="Pekerjaan / status" error={form.errors.occupation}>
                        <NativeSelect value={form.data.occupation} onChange={(e) => form.setData('occupation', e.target.value)}>
                            <option value="">Pilih</option>
                            {occupations.map((o) => (
                                <option key={o.value} value={o.value}>
                                    {o.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                </div>
                <Field label="Kampus / kantor">
                    <Input value={form.data.institution} onChange={(e) => form.setData('institution', e.target.value)} />
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Nama kontak darurat">
                        <Input value={form.data.emergency_contact_name} onChange={(e) => form.setData('emergency_contact_name', e.target.value)} placeholder="Contoh: Ibu Sari" />
                    </Field>
                    <Field label="Nomor kontak darurat">
                        <Input
                            inputMode="tel"
                            value={form.data.emergency_contact_phone}
                            onChange={(e) => form.setData('emergency_contact_phone', e.target.value)}
                            placeholder="08123456789"
                        />
                    </Field>
                </div>
                <Button type="submit" loading={form.processing} className="justify-self-start">
                    Simpan profil
                </Button>
            </form>
            <section id="preferensi" className="mt-6 max-w-xl scroll-mt-24 rounded-2xl bg-surface p-5 md:p-6" aria-labelledby="preferensi-judul">
                <h2 id="preferensi-judul" className="text-lg font-semibold md:text-xl">
                    Preferensi pencarian
                </h2>
                <p className="mt-1 mb-5 text-[15px] text-ink-2">Dipakai untuk rekomendasi kos di beranda. Ubah lokasi tujuan kapan saja jika rencana Anda berubah.</p>
                <PreferencesForm initial={preferences} facilities={facilityOptions} url="/akun/profil/preferensi" method="put" submitLabel="Simpan preferensi" />
            </section>
            <div className="mt-6">
                <DataPrivacyPanel privacy={privacy} />
            </div>
        </>
    );
}

import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { LocationAutocomplete } from '@/components/public/location-autocomplete';
import { Field, MoneyInput } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Input, NativeSelect } from '@/components/ui/input';
import { cn } from '@/lib/utils';

const MAX_FACILITIES = 8;

type Method = 'post' | 'put' | 'patch';
type Option = { value: string; label: string };

type FormProps = {
    /** Alamat tujuan formulir dan metode HTTP-nya. */
    url: string;
    method?: Method;
    submitLabel: string;
    /** Dipanggil setelah berhasil disimpan (mis. pindah ke langkah berikutnya). */
    onSaved?: () => void;
    /** Tombol tambahan di samping Simpan (mis. Kembali, Lewati dulu). */
    actions?: ReactNode;
};

function Actions({ processing, submitLabel, children }: { processing: boolean; submitLabel: string; children?: ReactNode }) {
    return (
        <div className="mt-1 flex flex-wrap items-center justify-between gap-3">
            <div className="flex flex-wrap items-center gap-2">{children}</div>
            <Button type="submit" loading={processing} size="lg">
                {submitLabel}
            </Button>
        </div>
    );
}

function Chip({
    active,
    onClick,
    children,
    role = 'radio',
    disabled,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
    role?: 'radio' | 'checkbox';
    disabled?: boolean;
}) {
    return (
        <button
            type="button"
            role={role}
            aria-checked={active}
            disabled={disabled}
            onClick={onClick}
            className={cn(
                'h-10 rounded-full border px-4 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-40',
                active ? 'border-charcoal bg-charcoal text-smoke' : 'border-line bg-surface text-ink-2 hover:border-line-strong hover:text-ink',
            )}
        >
            {children}
        </button>
    );
}

const TYPES: [string, string][] = [
    ['', 'Semua'],
    ['putra', 'Putra'],
    ['putri', 'Putri'],
    ['campur', 'Campur'],
];

const CYCLES: [string, string][] = [
    ['', 'Belum tahu'],
    ['1', 'Bulanan'],
    ['3', 'Tiap 3 bulan'],
    ['6', 'Tiap 6 bulan'],
    ['12', 'Tahunan'],
];

export type Preferences = {
    location?: string;
    budget_min?: number;
    budget_max?: number;
    type?: string;
    cycle?: number;
    move_in?: string;
    facilities?: number[];
};

function tomorrow() {
    const d = new Date();
    d.setDate(d.getDate() + 1);

    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

/**
 * Preferensi pencarian kos. "Lokasi tujuan" adalah kampus/kantor/area yang ingin dekat dengan kos, bukan alamat rumah,
 * dan bisa diubah kapan saja di Profil.
 */
export function PreferencesForm({
    initial,
    facilities,
    url,
    method = 'post',
    submitLabel,
    onSaved,
    actions,
}: FormProps & { initial: Preferences | null; facilities: { id: number; name: string }[] }) {
    const form = useForm({
        location: initial?.location ?? '',
        budget_min: (initial?.budget_min ?? '') as number | '',
        budget_max: (initial?.budget_max ?? '') as number | '',
        type: initial?.type ?? '',
        cycle: initial?.cycle ? String(initial.cycle) : '',
        move_in: initial?.move_in ?? '',
        facilities: initial?.facilities ?? ([] as number[]),
    });

    const toggleFacility = (id: number) =>
        form.setData('facilities', form.data.facilities.includes(id) ? form.data.facilities.filter((f) => f !== id) : [...form.data.facilities, id]);

    return (
        <form
            className="grid gap-5"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                form[method](url, { preserveScroll: true, preserveState: true, onSuccess: () => onSaved?.() });
            }}
        >
            <Field label="Lokasi tujuan" hint="Kampus, kantor, atau area yang ingin Anda dekati. Bisa diubah kapan saja di Profil." error={form.errors.location}>
                <div className="relative">
                    <LocationAutocomplete
                        value={form.data.location}
                        onChange={(v) => form.setData('location', v)}
                        onPick={(p) => form.setData('location', p.params.lokasi ?? p.label)}
                        placeholder="Contoh: Universitas Indonesia, Stasiun Tebet, Bandung"
                        className="h-10 w-full rounded-[10px] border border-line bg-surface px-3.5 text-[15px] outline-none hover:border-line-strong focus:border-charcoal"
                    />
                </div>
            </Field>

            <fieldset className="grid gap-1.5">
                <legend className="text-[13px] font-semibold">Anggaran per bulan</legend>
                <div className="grid grid-cols-2 gap-3">
                    <MoneyInput value={form.data.budget_min} onChange={(v) => form.setData('budget_min', v)} placeholder="Minimum" invalid={!!form.errors.budget_min} />
                    <MoneyInput value={form.data.budget_max} onChange={(v) => form.setData('budget_max', v)} placeholder="Maksimum" invalid={!!form.errors.budget_max} />
                </div>
                {(form.errors.budget_min || form.errors.budget_max) && (
                    <p className="text-[13px] text-danger" role="alert">
                        {form.errors.budget_max ?? form.errors.budget_min}
                    </p>
                )}
            </fieldset>

            <fieldset className="grid gap-2">
                <legend className="text-[13px] font-semibold">Tipe kos</legend>
                <div className="flex flex-wrap gap-2" role="radiogroup" aria-label="Tipe kos">
                    {TYPES.map(([value, label]) => (
                        <Chip key={value} active={form.data.type === value} onClick={() => form.setData('type', value)}>
                            {label}
                        </Chip>
                    ))}
                </div>
            </fieldset>

            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Durasi bayar" error={form.errors.cycle}>
                    <NativeSelect value={form.data.cycle} onChange={(e) => form.setData('cycle', e.target.value)}>
                        {CYCLES.map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
                <Field label="Perkiraan tanggal mulai" error={form.errors.move_in}>
                    <Input type="date" min={tomorrow()} value={form.data.move_in} onChange={(e) => form.setData('move_in', e.target.value)} />
                </Field>
            </div>

            <fieldset className="grid gap-2">
                <legend className="text-[13px] font-semibold">
                    Fasilitas yang harus ada <span className="font-normal text-ink-2">(pilih sampai {MAX_FACILITIES})</span>
                </legend>
                <div className="flex flex-wrap gap-2">
                    {facilities.map((f) => (
                        <Chip
                            key={f.id}
                            role="checkbox"
                            active={form.data.facilities.includes(f.id)}
                            disabled={!form.data.facilities.includes(f.id) && form.data.facilities.length >= MAX_FACILITIES}
                            onClick={() => toggleFacility(f.id)}
                        >
                            {f.name}
                        </Chip>
                    ))}
                </div>
                {form.errors.facilities && (
                    <p className="text-[13px] text-danger" role="alert">
                        {form.errors.facilities}
                    </p>
                )}
            </fieldset>

            <Actions processing={form.processing} submitLabel={submitLabel}>
                {actions}
            </Actions>
        </form>
    );
}

/** Profil singkat pencari kos: dipakai untuk menyaring kos putra/putri dan mempercepat pengajuan sewa. */
export function TenantProfileForm({
    initial,
    genders,
    occupations,
    url,
    method = 'post',
    submitLabel,
    onSaved,
    actions,
}: FormProps & {
    initial: { gender: string | null; occupation: string | null; institution: string | null; emergency_contact_name: string | null; emergency_contact_phone: string | null };
    genders: Option[];
    occupations: Option[];
}) {
    const form = useForm({
        gender: initial.gender ?? '',
        occupation: initial.occupation ?? '',
        institution: initial.institution ?? '',
        emergency_contact_name: initial.emergency_contact_name ?? '',
        emergency_contact_phone: initial.emergency_contact_phone ?? '',
    });

    return (
        <form
            className="grid gap-5"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                form[method](url, { preserveScroll: true, preserveState: true, onSuccess: () => onSaved?.() });
            }}
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Jenis kelamin" hint="Agar kos putra/putri yang tidak sesuai tidak ditampilkan saat mengajukan." error={form.errors.gender}>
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
            <Field label="Kampus / kantor" error={form.errors.institution}>
                <Input value={form.data.institution} onChange={(e) => form.setData('institution', e.target.value)} placeholder="Contoh: Universitas Indonesia" />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Nama kontak darurat" error={form.errors.emergency_contact_name}>
                    <Input value={form.data.emergency_contact_name} onChange={(e) => form.setData('emergency_contact_name', e.target.value)} placeholder="Contoh: Ibu Sari" />
                </Field>
                <Field label="Nomor kontak darurat" error={form.errors.emergency_contact_phone}>
                    <Input
                        inputMode="tel"
                        value={form.data.emergency_contact_phone}
                        onChange={(e) => form.setData('emergency_contact_phone', e.target.value)}
                        placeholder="08123456789"
                    />
                </Field>
            </div>
            <p className="text-[13px] text-ink-2">
                Cukup satu orang yang bisa dihubungi saat darurat, boleh dikosongkan. Hanya dilihat pemilik kos yang menyetujui pengajuan Anda, dan disimpan terenkripsi.
            </p>
            <Actions processing={form.processing} submitLabel={submitLabel}>
                {actions}
            </Actions>
        </form>
    );
}

/** Data usaha pemilik kos. */
export function BusinessForm({
    initial,
    propertyCounts,
    url,
    method = 'post',
    submitLabel,
    onSaved,
    actions,
}: FormProps & { initial: { business_name: string | null; city: string | null; expected_properties: string | null }; propertyCounts: Record<string, string> }) {
    const form = useForm({
        business_name: initial.business_name ?? '',
        city: initial.city ?? '',
        expected_properties: initial.expected_properties ?? '',
    });

    return (
        <form
            className="grid gap-5"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                form[method](url, { preserveScroll: true, preserveState: true, onSuccess: () => onSaved?.() });
            }}
        >
            <Field label="Nama kos atau usaha" hint="Boleh dikosongkan. Bisa diisi atau diubah nanti." error={form.errors.business_name}>
                <Input value={form.data.business_name} onChange={(e) => form.setData('business_name', e.target.value)} placeholder="Contoh: Kos Melati" />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Kota lokasi kos" error={form.errors.city}>
                    <Input value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} placeholder="Contoh: Depok" />
                </Field>
                <Field label="Jumlah properti" error={form.errors.expected_properties}>
                    <NativeSelect value={form.data.expected_properties} onChange={(e) => form.setData('expected_properties', e.target.value)}>
                        <option value="">Pilih</option>
                        {Object.entries(propertyCounts).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            </div>
            <Actions processing={form.processing} submitLabel={submitLabel}>
                {actions}
            </Actions>
        </form>
    );
}

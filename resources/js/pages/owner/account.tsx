import { Head, useForm } from '@inertiajs/react';
import { DataPrivacyPanel, type PrivacyInfo } from '@/components/account/data-privacy-panel';
import { BusinessForm } from '@/components/onboarding/forms';
import { Field } from '@/components/shared/field';
import { PageHeader, Panel } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { date } from '@/lib/format';

type Props = {
    account: { name: string; email: string | null; phone: string | null; joined: string | null };
    contact: { whatsapp_enabled: boolean; whatsapp_phone: string | null };
    business: { business_name: string | null; city: string | null; expected_properties: string | null };
    propertyCounts: Record<string, string>;
    privacy: PrivacyInfo;
};

/** Akun pemilik kos: data akun dan hak atas data pribadi. */
export default function OwnerAccount({ account, contact, business, propertyCounts, privacy }: Props) {
    const form = useForm({ whatsapp_enabled: contact.whatsapp_enabled, whatsapp_phone: contact.whatsapp_phone ?? '' });

    return (
        <>
            <Head title="Akun saya" />
            <PageHeader title="Akun saya" description="Data akun Anda dan pengaturan privasi." />
            <div className="grid max-w-3xl gap-4">
                <Panel title="Data akun">
                    <dl className="grid gap-4 sm:grid-cols-2">
                        {[
                            ['Nama', account.name],
                            ['Email', account.email ?? '–'],
                            ['Nomor WhatsApp', account.phone ?? '–'],
                            ['Bergabung', account.joined ? date(account.joined) : '–'],
                        ].map(([k, v]) => (
                            <div key={k}>
                                <dt className="text-[13px] text-ink-2">{k}</dt>
                                <dd className="mt-0.5 font-semibold">{v}</dd>
                            </div>
                        ))}
                    </dl>
                </Panel>
                <Panel title="Data usaha">
                    <BusinessForm initial={business} propertyCounts={propertyCounts} url="/pemilik/akun/usaha" method="patch" submitLabel="Simpan" />
                </Panel>
                <Panel title="Kontak untuk pencari kos">
                    <p className="text-[15px] text-ink-2">
                        Tombol <strong className="text-ink">Hubungi Pemilik</strong> (chat di Seatap) selalu tampil di halaman kos Anda. Anda bisa menambahkan WhatsApp sebagai
                        pilihan lain.
                    </p>
                    <form
                        className="mt-4 grid gap-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.patch('/pemilik/akun/kontak', { preserveScroll: true });
                        }}
                    >
                        <label className="flex items-center gap-3 text-[15px] font-medium">
                            <input
                                type="checkbox"
                                className="size-5 accent-charcoal"
                                checked={form.data.whatsapp_enabled}
                                onChange={(e) => form.setData('whatsapp_enabled', e.target.checked)}
                            />
                            Tampilkan tombol WhatsApp di halaman kos
                        </label>
                        <Field
                            label="Nomor WhatsApp untuk pencari kos"
                            hint={`Kosongkan untuk memakai nomor akun${account.phone ? ` (${account.phone})` : ''}.`}
                            error={form.errors.whatsapp_phone}
                        >
                            <Input
                                inputMode="tel"
                                placeholder="0812 3456 7890"
                                value={form.data.whatsapp_phone}
                                onChange={(e) => form.setData('whatsapp_phone', e.target.value)}
                                aria-invalid={!!form.errors.whatsapp_phone}
                            />
                        </Field>
                        <div>
                            <Button type="submit" disabled={form.processing}>
                                Simpan
                            </Button>
                        </div>
                    </form>
                </Panel>
                <DataPrivacyPanel privacy={privacy} />
            </div>
        </>
    );
}

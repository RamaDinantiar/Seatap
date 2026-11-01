import { Head } from '@inertiajs/react';
import { DataPrivacyPanel, type PrivacyInfo } from '@/components/account/data-privacy-panel';
import { PageHeader, Panel } from '@/components/shared/page-header';
import { date } from '@/lib/format';

type Props = { account: { name: string; email: string | null; phone: string | null; joined: string | null }; privacy: PrivacyInfo };

/** Akun pemilik kos: data akun dan hak atas data pribadi. */
export default function OwnerAccount({ account, privacy }: Props) {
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
                <DataPrivacyPanel privacy={privacy} />
            </div>
        </>
    );
}

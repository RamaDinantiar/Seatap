import { Head } from '@inertiajs/react';
import { ChevronDown, MapPin, MessageCircle } from 'lucide-react';
import { useState } from 'react';
import { FacilityIcon } from '@/components/shared/facility-icon';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { cycleLabel, date, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Facility, Person, Tenancy } from '@/types';
import { responsive } from '@/lib/image';
import { RouteMap } from '@/components/public/lazy-maps';
import type { NearbyArea } from '@/components/public/route-map';

type Props = {
    tenancy: Tenancy;
    property: { name: string; address: string; rules: string | null; photo: string | null; lat: number; lng: number; common_facilities: Facility[] };
    roomFacilities: Facility[];
    owner: Person;
    nearby: NearbyArea[];
};

/** Kamar saya (PRD TEN-02, UI/UX Brief 7.3). */
export default function TenantRoom({ tenancy, property, roomFacilities, owner, nearby }: Props) {
    const [rulesOpen, setRulesOpen] = useState(false);

    return (
        <>
            <Head title="Kamar saya" />
            {property.photo && (
                <img {...responsive(property.photo, '100vw')} alt={`Tampak ${property.name}`} className="aspect-[16/9] w-full rounded-2xl object-cover md:aspect-[3/1]" />
            )}
            <div className="mt-5 flex items-start justify-between gap-3">
                <div>
                    <h1 className="text-[26px] font-semibold">Kamar {tenancy.room?.number}</h1>
                    <p className="text-[15px] text-ink-2">
                        {tenancy.room?.type} · {property.name}
                    </p>
                </div>
                <StatusBadge status={tenancy.status} />
            </div>

            <dl className="mt-5 grid grid-cols-2 gap-3 rounded-2xl bg-surface p-5 text-[15px] md:grid-cols-4">
                {[
                    ['Harga sewa', `${rupiah(tenancy.rent_amount)}/bulan`],
                    ['Mulai sewa', date(tenancy.start_date)],
                    [
                        'Masa berlaku',
                        tenancy.end_date ? `Sampai ${date(tenancy.end_date)}` : `Berjalan, diperpanjang otomatis per ${cycleLabel(tenancy.cycle_months).toLowerCase()}`,
                    ],
                    ['Deposit', `${rupiah(tenancy.deposit_amount)} · ${tenancy.deposit_status}`],
                ].map(([k, v]) => (
                    <div key={k}>
                        <dt className="text-[13px] text-ink-2">{k}</dt>
                        <dd className="mt-0.5 font-semibold">{v}</dd>
                    </div>
                ))}
            </dl>

            <section className="mt-4 rounded-2xl bg-surface p-5">
                <h2 className="text-base font-semibold">Fasilitas kamar</h2>
                <ul className="mt-3 flex flex-wrap gap-2">
                    {roomFacilities.map((f) => (
                        <li key={f.name} className="flex items-center gap-1.5 rounded-full bg-ice px-3 py-1.5 text-[13px] font-medium">
                            <FacilityIcon name={f.icon} className="size-4" /> {f.name}
                        </li>
                    ))}
                </ul>
                <h2 className="mt-5 text-base font-semibold">Fasilitas umum</h2>
                <ul className="mt-3 flex flex-wrap gap-2">
                    {property.common_facilities.map((f) => (
                        <li key={f.name} className="flex items-center gap-1.5 rounded-full bg-ice px-3 py-1.5 text-[13px] font-medium">
                            <FacilityIcon name={f.icon} className="size-4" /> {f.name}
                        </li>
                    ))}
                </ul>
            </section>

            {property.rules && (
                <section className="mt-4 rounded-2xl bg-surface">
                    <button className="flex w-full items-center justify-between p-5 text-left" onClick={() => setRulesOpen((v) => !v)} aria-expanded={rulesOpen}>
                        <h2 className="text-base font-semibold">Peraturan kos</h2>
                        <ChevronDown className={cn('size-5 transition-transform', rulesOpen && 'rotate-180')} />
                    </button>
                    {rulesOpen && (
                        <ul className="list-disc space-y-1 px-10 pb-5 text-[15px]">
                            {property.rules.split('\n').map((r) => (
                                <li key={r}>{r}</li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            <section className="mt-4 rounded-2xl bg-surface p-5">
                <h2 className="text-base font-semibold">Alamat</h2>
                <p className="mt-2 flex items-start gap-2 text-[15px]">
                    <MapPin className="mt-0.5 size-4 shrink-0" /> {property.address}
                </p>
                <RouteMap lat={property.lat} lng={property.lng} approx={false} nearby={nearby} className="mt-4" />
                <div className="mt-4 flex flex-wrap gap-2">
                    {owner.whatsapp_url && (
                        <Button asChild variant="outline">
                            <a href={owner.whatsapp_url} target="_blank" rel="noopener noreferrer">
                                <MessageCircle /> Hubungi pemilik
                            </a>
                        </Button>
                    )}
                </div>
            </section>
        </>
    );
}

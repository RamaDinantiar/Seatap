import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Seo, type SeoData } from '@/components/seo/seo';
import PublicLayout from '@/layouts/public-layout';
import { date } from '@/lib/format';

export type LegalProps = { seo: SeoData; version: string; reviewed: boolean };

/** Kerangka halaman dokumen legal: judul, versi, label draf, daftar isi, dan bagian-bagian bernomor. */
export function LegalDocument({
    seo,
    version,
    reviewed,
    title,
    intro,
    sections,
}: LegalProps & { title: string; intro: ReactNode; sections: { id: string; title: string; body: ReactNode }[] }) {
    return (
        <PublicLayout>
            <Seo seo={seo} />
            <article className="container-page mx-auto max-w-[860px] pt-32 pb-16 md:pt-40">
                <p className="text-sm text-ink-2">Berlaku sejak {date(version)}</p>
                <h1 className="mt-2 font-display text-[34px] leading-tight font-semibold md:text-[44px]">{title}</h1>
                {!reviewed && (
                    <p className="mt-5 rounded-xl border border-warning/30 bg-warning-bg px-4 py-3 text-sm text-warning" role="note">
                        <strong>Versi draf.</strong> Dokumen ini masih dalam peninjauan hukum dan dapat berubah sebelum Seatap resmi diluncurkan.
                    </p>
                )}
                <div className="mt-6 text-[16px] leading-relaxed text-ink-2">{intro}</div>

                <nav aria-label="Daftar isi" className="mt-8 rounded-2xl bg-ice p-5">
                    <h2 className="text-sm font-semibold text-ink">Daftar isi</h2>
                    <ol className="mt-3 grid gap-1.5 text-sm sm:grid-cols-2">
                        {sections.map((s, i) => (
                            <li key={s.id}>
                                <a href={`#${s.id}`} className="text-ink-2 underline-offset-4 hover:text-ink hover:underline">
                                    {i + 1}. {s.title}
                                </a>
                            </li>
                        ))}
                    </ol>
                </nav>

                {sections.map((s, i) => (
                    <section key={s.id} id={s.id} className="mt-10 scroll-mt-28">
                        <h2 className="font-display text-[22px] font-semibold">
                            {i + 1}. {s.title}
                        </h2>
                        <div className="legal-body mt-3 space-y-3 text-[15px] leading-relaxed text-ink-2 [&_li]:ml-5 [&_li]:list-disc [&_li]:pl-1 [&_strong]:text-ink [&_ul]:space-y-1.5">
                            {s.body}
                        </div>
                    </section>
                ))}
            </article>
        </PublicLayout>
    );
}

/** Identitas & kontak penyelenggara dari konfigurasi server; teks pengganti bila belum diisi. */
export function CompanyContact() {
    const company = usePage().props.company;

    return (
        <ul>
            <li>
                Penyelenggara: <strong>{company.legal_name ?? 'Seatap'}</strong>
                {company.address && <>, {company.address}</>}
            </li>
            {company.email && (
                <li>
                    Email:{' '}
                    <a href={`mailto:${company.email}`} className="font-semibold text-ink underline">
                        {company.email}
                    </a>
                </li>
            )}
            {company.whatsapp && (
                <li>
                    WhatsApp:{' '}
                    <a href={`https://wa.me/${company.whatsapp}`} className="font-semibold text-ink underline" target="_blank" rel="noopener noreferrer">
                        +{company.whatsapp}
                    </a>
                </li>
            )}
            {company.pse_number && <li>Tanda Daftar Penyelenggara Sistem Elektronik: {company.pse_number}</li>}
            <li>
                Atau lewat halaman{' '}
                <Link href="/#bantuan" className="font-semibold text-ink underline">
                    Bantuan
                </Link>
                .
            </li>
        </ul>
    );
}

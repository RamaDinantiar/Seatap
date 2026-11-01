import { Seo, type SeoData } from '@/components/seo/seo';
import { ExternalLink } from 'lucide-react';
import PublicLayout from '@/layouts/public-layout';
import { AREA_PHOTO_CREDITS } from '@/lib/area-credits';

/** Atribusi foto berlisensi Creative Commons yang dipakai di situs (ditautkan dari footer). */
export default function Credits({ seo }: { seo: SeoData }) {
    const credits = Object.entries(AREA_PHOTO_CREDITS);

    return (
        <PublicLayout>
            <Seo seo={seo} />
            <section className="container-page mx-auto max-w-[860px] pt-36 md:pt-44">
                <h1 className="font-display text-[34px] leading-tight font-semibold tracking-normal md:text-[44px]">Kredit Foto</h1>
                <p className="mt-4 max-w-[620px] text-base leading-relaxed text-ink-2">
                    Sebagian foto kawasan di bagian Destinasi Favorit berasal dari Wikimedia Commons dan dipakai sesuai lisensi Creative Commons masing-masing. Foto telah dipotong
                    agar sesuai ukuran kartu. Terima kasih kepada para fotografer berikut.
                </p>

                <ul className="mt-10 grid gap-4 sm:grid-cols-2">
                    {credits.map(([image, c]) => (
                        <li key={image} className="flex gap-4 rounded-2xl bg-ice p-3">
                            <img src={image} alt={`Foto kawasan ${c.place}`} loading="lazy" className="aspect-[223/276] w-20 shrink-0 rounded-xl object-cover" />
                            <div className="min-w-0 py-1 text-sm">
                                <p className="font-semibold text-ink">{c.place}</p>
                                <p className="mt-1 text-ink-2">Foto oleh {c.author}</p>
                                <p className="text-ink-2">Lisensi {c.license}</p>
                                <a
                                    href={c.source}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="mt-2 inline-flex items-center gap-1 font-semibold text-ink underline-offset-4 hover:underline"
                                >
                                    Lihat di Wikimedia Commons <ExternalLink className="size-3.5" />
                                </a>
                            </div>
                        </li>
                    ))}
                </ul>

                <p className="mt-8 text-[13px] text-ink-3">
                    Ubin peta © kontributor{' '}
                    <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" className="underline underline-offset-2 hover:text-ink-2">
                        OpenStreetMap
                    </a>
                    .
                </p>
            </section>
        </PublicLayout>
    );
}

import { Head } from '@inertiajs/react';

export type SeoData = {
    title: string;
    description: string;
    canonical: string;
    image: string;
    type: string;
    robots: string | null;
    json_ld: Record<string, unknown>[];
};

/**
 * Tag SEO halaman publik (data dirakit di server, App\Support\Seo). `head-key` mencegah tag ganda saat berpindah halaman.
 * JSON-LD di-escape `<` agar teks dari pemilik (nama/deskripsi kos) tidak bisa menutup tag <script>.
 */
export function Seo({ seo }: { seo: SeoData }) {
    return (
        <Head title={seo.title}>
            <meta head-key="description" name="description" content={seo.description} />
            <link head-key="canonical" rel="canonical" href={seo.canonical} />
            {seo.robots && <meta head-key="robots" name="robots" content={seo.robots} />}
            <meta head-key="og:site_name" property="og:site_name" content="Seatap" />
            <meta head-key="og:locale" property="og:locale" content="id_ID" />
            <meta head-key="og:type" property="og:type" content={seo.type === 'place' ? 'place' : 'website'} />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            <meta head-key="og:description" property="og:description" content={seo.description} />
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            <meta head-key="og:image" property="og:image" content={seo.image} />
            <meta head-key="twitter:card" name="twitter:card" content="summary_large_image" />
            {seo.json_ld.map((data, i) => (
                <script key={i} head-key={`ld-${i}`} type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(data).replace(/</g, '\\u003c') }} />
            ))}
        </Head>
    );
}

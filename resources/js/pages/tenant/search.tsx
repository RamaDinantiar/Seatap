import { SearchView } from '@/pages/public/search';

type Props = Parameters<typeof SearchView>[0];

/** Cari kos dari dalam akun pencari: isi sama dengan /cari, tetapi tetap di layout akun (header + bottom nav). */
export default function TenantSearch(props: Omit<Props, 'basePath' | 'inAccount'>) {
    return <SearchView {...props} basePath="/akun/cari" inAccount />;
}

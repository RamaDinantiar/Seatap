import { Head } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { PropertyCard } from '@/components/public/property-card';
import { EmptyState } from '@/components/shared/empty-state';
import type { PropertyCard as Card } from '@/types';

export default function TenantFavorites({ favorites }: { favorites: Card[] }) {
    return (
        <>
            <Head title="Favorit" />
            <h1 className="text-[28px] font-semibold">Favorit</h1>
            <div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {favorites.map((p) => (
                    <PropertyCard key={p.id} property={p} />
                ))}
            </div>
            {favorites.length === 0 && (
                <EmptyState icon={<Heart />} className="bg-surface">
                    Simpan kos yang Anda suka dengan menekan ikon hati.
                </EmptyState>
            )}
        </>
    );
}

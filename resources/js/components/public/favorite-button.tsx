import { router, usePage } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Tombol favorit; jika belum masuk, diarahkan ke halaman masuk lalu kembali (PRD PUB-02 KP3). */
export function FavoriteButton({ propertyId, active, className }: { propertyId: string; active: boolean; className?: string }) {
    const { auth } = usePage().props;

    const toggle = (e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();

        if (!auth.user) {
            router.visit('/masuk');

            return;
        }

        router.post(`/akun/favorit/${propertyId}`, {}, { preserveScroll: true, preserveState: true });
    };

    return (
        <button
            type="button"
            onClick={toggle}
            aria-label={active ? 'Hapus dari favorit' : 'Simpan ke favorit'}
            aria-pressed={active}
            className={cn('grid size-9 place-items-center rounded-full bg-smoke/95 text-ink shadow-sm transition-transform hover:scale-105 active:scale-95', className)}
        >
            <Heart className={cn('size-[18px]', active && 'fill-danger text-danger')} strokeWidth={1.75} />
        </button>
    );
}

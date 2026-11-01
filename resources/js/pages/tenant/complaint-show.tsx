import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { PhotoGallery } from '@/components/complaints/photos';
import { StatusBadge } from '@/components/shared/status-badge';
import { Timeline } from '@/components/shared/timeline';
import { Button } from '@/components/ui/button';
import type { Complaint } from '@/types';

export default function ComplaintShow({ complaint }: { complaint: Complaint }) {
    return (
        <>
            <Head title={complaint.title} />
            <Link href="/akun/keluhan" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
                <ChevronLeft className="size-4" /> Keluhan
            </Link>
            <article className="mt-4 rounded-2xl bg-surface p-6">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-sm text-ink-2">
                            {complaint.number} · {complaint.category.label} · Kamar {complaint.room}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold">{complaint.title}</h1>
                    </div>
                    <StatusBadge status={complaint.status} />
                </div>
                <p className="mt-4 text-[15px] leading-relaxed">{complaint.description}</p>
                <PhotoGallery photos={complaint.photos} className="mt-4" />
                <h2 className="mt-8 mb-4 text-base font-semibold">Linimasa</h2>
                <Timeline updates={complaint.updates} />
                {complaint.status.value === 'menunggu' && (
                    <Button variant="outline" className="mt-6" onClick={() => confirm('Batalkan keluhan ini?') && router.post(`/akun/keluhan/${complaint.id}/batal`)}>
                        Batalkan keluhan
                    </Button>
                )}
            </article>
        </>
    );
}

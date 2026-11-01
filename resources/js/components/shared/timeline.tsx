import { PhotoGallery } from '@/components/complaints/photos';
import { StatusBadge } from '@/components/shared/status-badge';
import { dateTime } from '@/lib/format';
import type { ComplaintUpdate } from '@/types';

/** Linimasa keluhan (UI/UX Brief 4). */
export function Timeline({ updates }: { updates: ComplaintUpdate[] }) {
    return (
        <ol className="relative space-y-5 border-l border-line pl-6">
            {updates.map((u) => (
                <li key={u.id} className="relative">
                    <span className="absolute top-1 -left-[29px] size-2.5 rounded-full bg-charcoal ring-4 ring-surface" />
                    <div className="flex flex-wrap items-center gap-2 text-sm">
                        <span className="font-semibold">{u.is_owner ? `${u.author} (pemilik)` : u.author}</span>
                        {u.to_status && <StatusBadge status={u.to_status} />}
                        <span className="text-ink-2">{dateTime(u.created_at)}</span>
                    </div>
                    {u.message && <p className="mt-1.5 rounded-xl bg-ice px-3.5 py-2.5 text-[15px]">{u.message}</p>}
                    <PhotoGallery photos={u.photos ?? []} className="mt-2" />
                    {!u.message && u.to_status?.value === 'menunggu' && <p className="mt-1 text-sm text-ink-2">Keluhan dibuat.</p>}
                </li>
            ))}
        </ol>
    );
}

import { Head, Link } from '@inertiajs/react';
import { MessageSquareWarning, Plus } from 'lucide-react';
import { EmptyState } from '@/components/shared/empty-state';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { relative } from '@/lib/format';
import type { Complaint } from '@/types';

export default function TenantComplaints({ complaints, canCreate }: { complaints: Complaint[]; canCreate: boolean }) {
    return (
        <>
            <Head title="Keluhan" />
            <div className="flex items-end justify-between gap-3">
                <h1 className="text-[28px] font-semibold">Keluhan</h1>
                {canCreate && (
                    <Button asChild>
                        <Link href="/akun/keluhan/buat">
                            <Plus /> Buat keluhan
                        </Link>
                    </Button>
                )}
            </div>
            <ul className="mt-5 grid gap-3">
                {complaints.map((c) => (
                    <li key={c.id}>
                        <Link href={`/akun/keluhan/${c.id}`} className="flex items-center justify-between gap-4 rounded-2xl bg-surface p-5 hover:ring-1 hover:ring-line">
                            <div className="min-w-0">
                                <p className="truncate font-semibold">{c.title}</p>
                                <p className="text-sm text-ink-2">
                                    {c.category.label} · {relative(c.created_at)}
                                </p>
                            </div>
                            <StatusBadge status={c.status} />
                        </Link>
                    </li>
                ))}
            </ul>
            {complaints.length === 0 && (
                <EmptyState icon={<MessageSquareWarning />} className="bg-surface">
                    Belum ada keluhan. Jika ada kerusakan di kamar, laporkan di sini agar segera ditangani.
                </EmptyState>
            )}
        </>
    );
}

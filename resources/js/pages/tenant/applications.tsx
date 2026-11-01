import { Head, Link } from '@inertiajs/react';
import { ClipboardList } from 'lucide-react';
import { EmptyState } from '@/components/shared/empty-state';
import { ApplicationCard } from '@/components/tenant/application-card';
import { Button } from '@/components/ui/button';
import type { Application } from '@/types';

export default function TenantApplications({ applications }: { applications: Application[] }) {
    return (
        <>
            <Head title="Pengajuan" />
            <h1 className="text-[28px] font-semibold">Pengajuan sewa</h1>
            <div className="mt-5 grid gap-3 md:grid-cols-2">
                {applications.map((a) => (
                    <ApplicationCard key={a.id} application={a} />
                ))}
            </div>
            {applications.length === 0 && (
                <EmptyState
                    icon={<ClipboardList />}
                    className="bg-surface"
                    action={
                        <Button asChild>
                            <Link href="/akun/cari">Cari kos</Link>
                        </Button>
                    }
                >
                    Belum ada pengajuan sewa.
                </EmptyState>
            )}
        </>
    );
}

import { createInertiaApp } from '@inertiajs/react';
import { lazy, Suspense } from 'react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';

// Layout dashboard diunduh hanya saat membuka area pemilik/akun, tidak membebani halaman publik.
const OwnerLayout = lazy(() => import('@/layouts/owner-layout'));
const TenantLayout = lazy(() => import('@/layouts/tenant-layout'));

const appName = import.meta.env.VITE_APP_NAME || 'Seatap';

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    // Layout persisten per area; halaman publik, autentikasi, dan link bayar membungkus dirinya sendiri.
    layout: (name) => {
        switch (true) {
            case name.startsWith('owner/'):
                return OwnerLayout;
            case name.startsWith('tenant/'):
                return TenantLayout;
            default:
                return null;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={200}>
                <Suspense fallback={null}>{app}</Suspense>
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#252525',
    },
});

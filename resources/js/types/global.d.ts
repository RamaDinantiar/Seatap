import type { Auth } from '@/types/auth';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            ownerBadges: { applications: number; complaints: number; messages: number } | null;
            unreadMessages: number;
            notifications: { unread: number; items: import('@/components/owner/notification-bell').OwnerNotification[] } | null;
            isOccupant: boolean;
            company: { legal_name: string | null; address: string | null; email: string | null; whatsapp: string | null; pse_number: string | null };
            toast: { type: 'success' | 'info' | 'warning' | 'error'; message: string } | null;
            [key: string]: unknown;
        };
    }
}

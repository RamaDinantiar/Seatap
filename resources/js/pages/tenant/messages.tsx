import { Head } from '@inertiajs/react';
import { ChatInbox, type ChatListItem, type ChatThread } from '@/components/chat/chat-inbox';
import { PageHeader } from '@/components/shared/page-header';

/** Pesan ke pemilik kos. Untuk bertanya atau survei; menyewa tetap lewat Ajukan Sewa. */
export default function TenantMessages({ conversations, active }: { conversations: ChatListItem[]; active: ChatThread | null }) {
    return (
        <>
            <Head title="Pesan" />
            <PageHeader title="Pesan" description="Percakapan Anda dengan pemilik kos. Untuk menyewa, gunakan Ajukan Sewa di halaman kos." />
            <ChatInbox
                conversations={conversations}
                active={active}
                basePath="/akun/pesan"
                emptyText="Buka halaman kos lalu pilih Hubungi Pemilik untuk bertanya langsung kepada pemilik."
            />
        </>
    );
}

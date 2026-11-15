import { Head } from '@inertiajs/react';
import { ChatInbox, type ChatListItem, type ChatThread, type ReportReasons } from '@/components/chat/chat-inbox';
import { PageHeader } from '@/components/shared/page-header';

/** Pesan dari calon penghuni dan penghuni. Pemilik membalas di sini; percakapan dimulai oleh penyewa. */
export default function OwnerMessages({ conversations, active, reportReasons }: { conversations: ChatListItem[]; active: ChatThread | null; reportReasons: ReportReasons }) {
    return (
        <>
            <Head title="Pesan" />
            <PageHeader title="Pesan" description="Pertanyaan dari pencari kos dan penghuni. Pengajuan sewa ada di menu Pengajuan." />
            <ChatInbox
                conversations={conversations}
                active={active}
                basePath="/pemilik/pesan"
                emptyText="Pesan dari pencari kos akan muncul di sini, dan Anda juga diberi tahu lewat lonceng notifikasi."
                reportReasons={reportReasons}
            />
        </>
    );
}

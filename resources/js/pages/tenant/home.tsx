import { Head, Link } from '@inertiajs/react';
import { ChevronRight, MessageCircle, MessageSquareWarning, Plus } from 'lucide-react';
import { StatusBadge } from '@/components/shared/status-badge';
import { ApplicationCard } from '@/components/tenant/application-card';
import { InvoiceCard } from '@/components/tenant/invoice-card';
import { Button } from '@/components/ui/button';
import { date, rupiah } from '@/lib/format';
import type { Application, Complaint, Invoice, Person, Status, Tenancy } from '@/types';

type Props = {
    tenancy: Tenancy & { property_name: string; owner: Person };
    activeInvoice: Invoice | null;
    nextInvoiceDate: string;
    recentPayments: { period: string; status: Status; late: boolean }[];
    latestComplaint: Complaint | null;
    applications: Application[];
};

/** Beranda penghuni: kamar → tagihan aktif → status 3 bulan → keluhan → kontak (UI/UX Brief 7.2). */
export default function TenantHome({ tenancy, activeInvoice, nextInvoiceDate, recentPayments, latestComplaint, applications }: Props) {
    return (
        <>
            <Head title="Beranda" />
            <h1 className="sr-only">Beranda penghuni</h1>
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5 [&>*]:min-w-0">
                <section className="rounded-2xl bg-charcoal p-5 text-smoke md:p-6">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <p className="text-sm text-smoke/70">Kamar Anda</p>
                            <h2 className="mt-1 text-xl font-semibold text-smoke">{tenancy.property_name}</h2>
                        </div>
                        <StatusBadge status={tenancy.status} className="bg-smoke text-ink" />
                    </div>
                    <p className="mt-3 text-[15px]">
                        Kamar {tenancy.room?.number} · {tenancy.room?.type}
                    </p>
                    <p className="mt-4 font-display text-2xl font-semibold tabular">
                        {rupiah(tenancy.rent_amount)}
                        <span className="font-sans text-sm font-medium text-smoke/70">/bulan</span>
                    </p>
                    <p className="mt-1 text-sm text-smoke/70">
                        Sejak {date(tenancy.start_date)} · {tenancy.end_date ? `berakhir ${date(tenancy.end_date)}` : 'berjalan'}
                    </p>
                    <Link href="/akun/kamar" className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-smoke hover:underline">
                        Detail kamar <ChevronRight className="size-4" />
                    </Link>
                </section>

                <section aria-labelledby="tagihan-aktif">
                    <h2 id="tagihan-aktif" className="sr-only">
                        Tagihan aktif
                    </h2>
                    {activeInvoice ? (
                        <InvoiceCard invoice={activeInvoice} prominent />
                    ) : (
                        <div className="flex h-full flex-col justify-center rounded-2xl bg-surface p-6">
                            <StatusBadge tone="success" label="Lunas" className="self-start" />
                            <p className="mt-3 text-lg font-semibold">Semua tagihan sudah lunas.</p>
                            <p className="mt-1 text-[15px] text-ink-2">Tagihan berikutnya terbit {date(nextInvoiceDate)}.</p>
                        </div>
                    )}
                </section>

                <section className="rounded-2xl bg-surface p-5">
                    <div className="flex items-center justify-between">
                        <h2 className="text-base font-semibold">Status pembayaran</h2>
                        <Link href="/akun/riwayat" className="text-sm font-semibold text-ink-2 hover:text-ink">
                            Riwayat
                        </Link>
                    </div>
                    <ul className="mt-4 grid grid-cols-3 gap-2">
                        {recentPayments.map((p) => (
                            <li key={p.period} className="rounded-xl bg-ice p-3 text-center">
                                <p className="text-[13px] font-medium text-ink-2">{p.period}</p>
                                <div className="mt-2 flex flex-col items-center gap-1">
                                    <StatusBadge status={p.status} />
                                    {p.late && <span className="text-[11px] font-semibold text-danger">Terlambat</span>}
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="rounded-2xl bg-surface p-5">
                    <div className="flex items-center justify-between">
                        <h2 className="text-base font-semibold">Keluhan terbaru</h2>
                        <Button asChild size="sm" variant="secondary">
                            <Link href="/akun/keluhan/buat">
                                <Plus /> Buat keluhan
                            </Link>
                        </Button>
                    </div>
                    {latestComplaint ? (
                        <Link href={`/akun/keluhan/${latestComplaint.id}`} className="mt-4 flex items-center justify-between gap-3 rounded-xl bg-ice p-4 hover:bg-[#e6e9eb]">
                            <div className="min-w-0">
                                <p className="truncate font-semibold">{latestComplaint.title}</p>
                                <p className="text-sm text-ink-2">{latestComplaint.category.label}</p>
                            </div>
                            <StatusBadge status={latestComplaint.status} />
                        </Link>
                    ) : (
                        <p className="mt-4 flex items-start gap-3 text-sm text-ink-2">
                            <MessageSquareWarning className="size-5 shrink-0" strokeWidth={1.5} />
                            Belum ada keluhan. Jika ada kerusakan di kamar, laporkan di sini agar segera ditangani.
                        </p>
                    )}
                </section>

                <section className="flex items-center justify-between gap-4 rounded-2xl bg-surface p-5 md:col-span-2">
                    <div>
                        <p className="text-sm text-ink-2">Pemilik kos</p>
                        <p className="font-semibold">{tenancy.owner.name}</p>
                    </div>
                    {tenancy.owner.whatsapp_url && (
                        <Button asChild variant="outline">
                            <a href={tenancy.owner.whatsapp_url} target="_blank" rel="noopener noreferrer">
                                <MessageCircle /> WhatsApp
                            </a>
                        </Button>
                    )}
                </section>

                {applications.length > 0 && (
                    <section className="md:col-span-2">
                        <h2 className="mb-3 text-base font-semibold">Pengajuan aktif</h2>
                        <div className="grid gap-3 md:grid-cols-2">
                            {applications.map((a) => (
                                <ApplicationCard key={a.id} application={a} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </>
    );
}

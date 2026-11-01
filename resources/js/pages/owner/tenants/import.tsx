import { Head, Link, router, useForm } from '@inertiajs/react';
import { CircleAlert, CircleCheck, ChevronLeft, Download, FileSpreadsheet, Upload } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { cycleLabel, date, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';

type PreviewRow = {
    row: number;
    ok: boolean;
    errors: string[];
    name: string | null;
    phone: string | null;
    room: string;
    start_date: string | null;
    rent_amount: number | null;
    cycle: number;
    first_period: string | null;
};

type Result = {
    imported: number;
    failed: { row: number; name: string | null; message: string }[];
};

type Props = {
    token: string | null;
    fileName: string | null;
    rows: PreviewRow[];
    result: Result | null;
    maxRows: number;
};

/** Impor penghuni lama dari Excel/CSV (PRD OWN-TEN-01 KP4): template → unggah → pratinjau → simpan. */
export default function TenantImport({ token, fileName, rows, result, maxRows }: Props) {
    const upload = useForm<{ file: File | null }>({ file: null });
    const [saving, setSaving] = useState(false);
    const valid = rows.filter((r) => r.ok).length;
    const invalid = rows.length - valid;

    const pick = (file: File | undefined) => {
        if (!file) {
            return;
        }

        upload.transform(() => ({ file }));
        upload.post('/pemilik/penghuni/impor', {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Impor penghuni" />
            <Link href="/pemilik/penghuni" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
                <ChevronLeft className="size-4" /> Penghuni
            </Link>
            <h1 className="mt-3 text-[28px] font-semibold md:text-[32px]">Impor penghuni</h1>
            <p className="mt-1.5 max-w-2xl text-[15px] text-ink-2">
                Tambahkan banyak penghuni lama sekaligus dari Excel atau CSV. Setiap penghuni baru mendapat link undangan untuk mengaktifkan akunnya, sama seperti tambah penghuni
                satu per satu.
            </p>

            {result && <ResultPanel result={result} />}

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <section className="rounded-2xl bg-surface p-5 md:p-6">
                    <Step n={1} title="Unduh template" />
                    <p className="mt-2 text-sm text-ink-2">Template berisi daftar kamar Tersedia milik Anda dan petunjuk pengisian setiap kolom.</p>
                    <Button variant="outline" className="mt-4" asChild>
                        <a href="/pemilik/penghuni/impor/template">
                            <Download /> Unduh template Excel
                        </a>
                    </Button>
                </section>

                <section className="rounded-2xl bg-surface p-5 md:p-6">
                    <Step n={2} title="Unggah file yang sudah diisi" />
                    <p className="mt-2 text-sm text-ink-2">Format .xlsx atau .csv, maksimal {maxRows} penghuni dan 2 MB. Data belum disimpan sampai Anda menekan Simpan.</p>
                    <Button className="mt-4" asChild loading={upload.processing}>
                        <label className="cursor-pointer">
                            <Upload /> {upload.processing ? 'Memeriksa…' : 'Pilih file'}
                            <input
                                type="file"
                                accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                className="sr-only"
                                onChange={(e) => {
                                    pick(e.target.files?.[0]);
                                    e.target.value = '';
                                }}
                            />
                        </label>
                    </Button>
                    {upload.errors.file && (
                        <p className="mt-3 text-sm text-danger" role="alert">
                            {upload.errors.file}
                        </p>
                    )}
                </section>
            </div>

            {token && (
                <section className="mt-4 rounded-2xl bg-surface p-5 md:p-6">
                    <div className="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <Step n={3} title="Periksa lalu simpan" />
                            <p className="mt-2 flex items-center gap-1.5 text-sm text-ink-2">
                                <FileSpreadsheet className="size-4" /> {fileName} · <span className="font-semibold text-success">{valid} siap</span>
                                {invalid > 0 && <span className="font-semibold text-danger">· {invalid} perlu diperbaiki</span>}
                            </p>
                        </div>
                        <Button
                            disabled={valid === 0}
                            loading={saving}
                            onClick={() =>
                                router.post(
                                    '/pemilik/penghuni/impor/simpan',
                                    { token },
                                    {
                                        onStart: () => setSaving(true),
                                        onFinish: () => setSaving(false),
                                    },
                                )
                            }
                        >
                            Simpan {valid} penghuni
                        </Button>
                    </div>
                    {invalid > 0 && (
                        <p className="mt-3 rounded-xl bg-warning-bg px-4 py-3 text-sm text-warning">
                            Baris yang bermasalah dilewati. Perbaiki di file lalu unggah ulang, atau simpan yang sudah benar dulu dan impor sisanya nanti.
                        </p>
                    )}

                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full min-w-[820px] text-sm [&_td]:pr-4 [&_th]:pr-4">
                            <thead>
                                <tr className="border-b border-line text-left text-[13px] text-ink-2">
                                    <th className="py-3 pr-3 font-medium">Baris</th>
                                    <th className="py-3 pr-3 font-medium">Nama</th>
                                    <th className="py-3 pr-3 font-medium">Kamar</th>
                                    <th className="py-3 pr-3 font-medium">Mulai sewa</th>
                                    <th className="py-3 pr-3 text-right font-medium">Tarif</th>
                                    <th className="py-3 pr-3 font-medium">Tagihan pertama</th>
                                    <th className="py-3 font-medium">Hasil pemeriksaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((r) => (
                                    <tr key={r.row} className={cn('border-b border-line align-top last:border-0', !r.ok && 'bg-danger-bg/40')}>
                                        <td className="py-3 pr-3 text-ink-2 tabular">{r.row}</td>
                                        <td className="py-3 pr-3">
                                            <span className="font-semibold">{r.name ?? '–'}</span>
                                            {r.phone && <span className="block text-[13px] text-ink-2">{r.phone}</span>}
                                        </td>
                                        <td className="py-3 pr-3">{r.room}</td>
                                        <td className="py-3 pr-3">{r.start_date ? date(r.start_date) : '–'}</td>
                                        <td className="py-3 pr-3 text-right tabular">
                                            {r.rent_amount ? rupiah(r.rent_amount) : '–'}
                                            <span className="block text-[13px] text-ink-2">{cycleLabel(r.cycle)}</span>
                                        </td>
                                        <td className="py-3 pr-3">{r.first_period ? date(r.first_period) : '–'}</td>
                                        <td className="py-3">
                                            {r.ok ? (
                                                <span className="inline-flex items-center gap-1.5 text-success">
                                                    <CircleCheck className="size-4" /> Siap
                                                </span>
                                            ) : (
                                                <ul className="space-y-1 text-danger">
                                                    {r.errors.map((e) => (
                                                        <li key={e} className="flex gap-1.5">
                                                            <CircleAlert className="mt-0.5 size-4 shrink-0" /> {e}
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            )}
        </>
    );
}

function Step({ n, title }: { n: number; title: string }) {
    return (
        <h2 className="flex items-center gap-2.5 text-lg font-semibold">
            <span className="grid size-7 place-items-center rounded-full bg-charcoal text-sm text-smoke">{n}</span>
            {title}
        </h2>
    );
}

function ResultPanel({ result }: { result: Result }) {
    return (
        <section className={cn('mt-6 rounded-2xl p-5 md:p-6', result.failed.length ? 'bg-warning-bg' : 'bg-success-bg')}>
            <p className="font-semibold">{result.imported} penghuni berhasil ditambahkan.</p>
            {result.imported > 0 && (
                <p className="mt-1 text-sm">
                    Bagikan link undangan dari halaman detail setiap penghuni.{' '}
                    <Link href="/pemilik/penghuni" className="font-semibold underline">
                        Lihat daftar penghuni
                    </Link>
                </p>
            )}
            {result.failed.length > 0 && (
                <ul className="mt-3 space-y-1 text-sm text-danger">
                    {result.failed.map((f) => (
                        <li key={f.row}>
                            Baris {f.row} ({f.name ?? 'tanpa nama'}): {f.message}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

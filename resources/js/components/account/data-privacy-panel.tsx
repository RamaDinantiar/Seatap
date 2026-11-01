import { Link, useForm } from '@inertiajs/react';
import { Download, ShieldCheck, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Field } from '@/components/shared/field';
import { PasswordInput } from '@/components/shared/password-input';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { dateTime } from '@/lib/format';

export type PrivacyInfo = { consentedAt: string | null; termsVersion: string | null; deleteBlockers: string[] };

/** Hak pemilik data (UU PDP): lihat persetujuan, unduh salinan data, hapus akun. */
export function DataPrivacyPanel({ privacy }: { privacy: PrivacyInfo }) {
    const [deleting, setDeleting] = useState(false);
    const form = useForm({ password: '', confirmation: '' });
    const blocked = privacy.deleteBlockers.length > 0;

    return (
        <section className="rounded-2xl bg-surface p-5 md:p-6" aria-labelledby="data-privasi">
            <h2 id="data-privasi" className="flex items-center gap-2 text-lg font-semibold">
                <ShieldCheck className="size-5" /> Data & privasi
            </h2>
            <p className="mt-1 text-sm text-ink-2">
                {privacy.consentedAt
                    ? `Anda menyetujui Syarat & Ketentuan dan Kebijakan Privasi pada ${dateTime(privacy.consentedAt)}.`
                    : 'Baca bagaimana kami mengelola data Anda.'}{' '}
                <Link href="/kebijakan-privasi" className="font-semibold text-ink underline">
                    Kebijakan Privasi
                </Link>
            </p>

            <div className="mt-5 grid gap-4 sm:grid-cols-2">
                <div className="rounded-xl border border-line p-4">
                    <h3 className="font-semibold">Unduh data saya</h3>
                    <p className="mt-1 text-sm text-ink-2">Salinan data akun, profil, sewa, tagihan, dan keluhan Anda dalam satu file JSON.</p>
                    <Button variant="outline" size="sm" className="mt-3" asChild>
                        <a href="/data-saya/unduh">
                            <Download /> Unduh data
                        </a>
                    </Button>
                </div>
                <div className="rounded-xl border border-line p-4">
                    <h3 className="font-semibold">Hapus akun</h3>
                    <p className="mt-1 text-sm text-ink-2">Identitas Anda dihapus permanen. Catatan transaksi tetap disimpan tanpa nama sesuai kewajiban hukum.</p>
                    {blocked && (
                        <ul className="mt-2 space-y-1 text-sm text-warning">
                            {privacy.deleteBlockers.map((b) => (
                                <li key={b}>{b}</li>
                            ))}
                        </ul>
                    )}
                    <Button variant="outline" size="sm" className="mt-3 text-danger" disabled={blocked} onClick={() => setDeleting(true)}>
                        <Trash2 /> Hapus akun
                    </Button>
                </div>
            </div>

            <Dialog open={deleting} onOpenChange={setDeleting}>
                <DialogContent>
                    <DialogTitle>Hapus akun secara permanen?</DialogTitle>
                    <DialogDescription>Anda akan keluar dan tidak bisa masuk lagi dengan akun ini. Tindakan ini tidak dapat dibatalkan.</DialogDescription>
                    <form
                        className="mt-2 grid gap-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/data-saya/hapus', { onFinish: () => form.reset('password') });
                        }}
                    >
                        <Field label="Kata sandi" error={form.errors.password}>
                            <PasswordInput autoComplete="current-password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                        </Field>
                        <Field label="Ketik HAPUS untuk mengonfirmasi" error={form.errors.confirmation}>
                            <Input autoComplete="off" value={form.data.confirmation} onChange={(e) => form.setData('confirmation', e.target.value)} />
                        </Field>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setDeleting(false)}>
                                Batal
                            </Button>
                            <Button type="submit" variant="destructive" loading={form.processing} disabled={form.data.confirmation !== 'HAPUS'}>
                                Hapus akun
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </section>
    );
}

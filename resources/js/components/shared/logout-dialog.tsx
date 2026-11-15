import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';

/** Konfirmasi sebelum keluar, supaya tidak keluar karena salah tekan. Dipakai di layout akun penyewa dan dashboard pemilik. */
export function LogoutDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
    const [busy, setBusy] = useState(false);

    return (
        <Dialog open={open} onOpenChange={(o) => !busy && onOpenChange(o)}>
            <DialogContent>
                <DialogTitle className="font-display text-xl font-semibold">Keluar dari Seatap?</DialogTitle>
                <DialogDescription>Anda perlu masuk lagi untuk membuka akun. Pesan yang sedang Anda ketik dan belum terkirim akan hilang.</DialogDescription>
                <div className="mt-2 flex justify-end gap-2">
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={busy}>
                        Tetap di sini
                    </Button>
                    <Button type="button" loading={busy} onClick={() => router.post('/logout', {}, { onStart: () => setBusy(true), onFinish: () => setBusy(false) })}>
                        Ya, keluar
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}

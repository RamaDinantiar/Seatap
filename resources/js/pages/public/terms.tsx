import { Link } from '@inertiajs/react';
import { CompanyContact, LegalDocument, type LegalProps } from '@/components/public/legal-document';

/**
 * Syarat & Ketentuan penggunaan Seatap (PP No. 80/2019 tentang Perdagangan Melalui Sistem Elektronik).
 * Naikkan `seatap.legal.terms_version` setiap kali isinya berubah.
 */
export default function Terms(props: LegalProps) {
    return (
        <LegalDocument
            {...props}
            title="Syarat & Ketentuan"
            intro={
                <p>
                    Dengan membuat akun atau memakai Seatap, Anda menyetujui syarat berikut. Bacalah bersama{' '}
                    <Link href="/kebijakan-privasi" className="font-semibold text-ink underline">
                        Kebijakan Privasi
                    </Link>
                    .
                </p>
            }
            sections={[
                {
                    id: 'layanan',
                    title: 'Tentang layanan',
                    body: (
                        <>
                            <p>Seatap mempertemukan pencari kos dengan pemilik kos, serta menyediakan alat untuk mengelola penghuni, tagihan, pembayaran, dan keluhan.</p>
                            <p>
                                <strong>Seatap bukan pihak dalam perjanjian sewa.</strong> Perjanjian sewa terjadi langsung antara penyewa dan pemilik kos. Pemilik kos bertanggung
                                jawab atas kamar, fasilitas, aturan kos, dan penyelesaian sewa.
                            </p>
                        </>
                    ),
                },
                {
                    id: 'akun',
                    title: 'Akun',
                    body: (
                        <ul>
                            <li>Data yang Anda berikan harus benar dan milik Anda sendiri.</li>
                            <li>Anda bertanggung jawab menjaga kerahasiaan kata sandi dan atas aktivitas yang terjadi di akun Anda.</li>
                            <li>Pengguna di bawah 18 tahun wajib mendapat persetujuan orang tua atau wali.</li>
                        </ul>
                    ),
                },
                {
                    id: 'pemilik',
                    title: 'Kewajiban pemilik kos',
                    body: (
                        <ul>
                            <li>Memiliki hak untuk menyewakan properti yang didaftarkan.</li>
                            <li>Menampilkan informasi, harga, foto, dan ketersediaan kamar yang benar dan selalu diperbarui.</li>
                            <li>Menanggapi pengajuan sewa sebelum batas waktu dan menangani keluhan penghuni dengan wajar.</li>
                            <li>Menggunakan data penghuni hanya untuk keperluan sewa, sesuai Kebijakan Privasi.</li>
                        </ul>
                    ),
                },
                {
                    id: 'pengajuan',
                    title: 'Pengajuan sewa dan pembayaran',
                    body: (
                        <ul>
                            <li>Pengajuan sewa yang tidak ditanggapi pemilik dalam 72 jam akan kedaluwarsa otomatis.</li>
                            <li>
                                Setelah disetujui, kamar ditahan untuk Anda sampai batas waktu pembayaran tagihan pertama. Bila tidak dibayar, pengajuan batal dan kamar kembali
                                tersedia.
                            </li>
                            <li>
                                Pembayaran online diproses oleh <strong>Xendit</strong>, penyedia jasa pembayaran berizin Bank Indonesia, dan dana diteruskan langsung ke akun
                                pembayaran pemilik kos. Biaya transaksi payment gateway ditanggung pemilik kos.
                            </li>
                            <li>Pembayaran yang dilakukan di luar Seatap (tunai atau transfer langsung) menjadi tanggung jawab penyewa dan pemilik kos.</li>
                            <li>Pengembalian deposit dan pembatalan sewa mengikuti kesepakatan antara penyewa dan pemilik kos.</li>
                        </ul>
                    ),
                },
                {
                    id: 'larangan',
                    title: 'Hal yang dilarang',
                    body: (
                        <ul>
                            <li>Mengiklankan properti fiktif, menyesatkan, atau yang bukan milik Anda.</li>
                            <li>Meminta pembayaran di luar Seatap dengan maksud menipu.</li>
                            <li>Mengunggah konten yang melanggar hukum, hak orang lain, atau berisi data pribadi orang lain tanpa izin.</li>
                            <li>Mengganggu, membobol, atau menyalahgunakan sistem Seatap.</li>
                        </ul>
                    ),
                },
                {
                    id: 'verifikasi',
                    title: 'Verifikasi dan penangguhan',
                    body: (
                        <p>
                            Setiap properti diperiksa sebelum ditayangkan. Seatap dapat menolak, menurunkan, atau menangguhkan properti, serta memblokir akun yang melanggar syarat
                            ini atau dilaporkan melakukan penipuan, dengan memberi tahu alasannya.
                        </p>
                    ),
                },
                {
                    id: 'tanggung-jawab',
                    title: 'Batas tanggung jawab',
                    body: (
                        <p>
                            Seatap berupaya agar layanan berjalan baik dan informasi akurat, tetapi tidak menjamin layanan selalu tanpa gangguan. Sejauh diizinkan hukum, Seatap
                            tidak bertanggung jawab atas sengketa sewa antara penyewa dan pemilik kos, maupun kerugian akibat informasi yang diberikan pengguna lain. Hak Anda
                            sebagai konsumen menurut Undang-Undang Perlindungan Konsumen tetap berlaku.
                        </p>
                    ),
                },
                {
                    id: 'akhir',
                    title: 'Menghentikan akun',
                    body: (
                        <p>
                            Anda dapat menghapus akun kapan saja melalui menu Data &amp; privasi, setelah sewa berjalan dan tagihan diselesaikan. Catatan transaksi tetap disimpan
                            sesuai kewajiban hukum.
                        </p>
                    ),
                },
                {
                    id: 'hukum',
                    title: 'Hukum yang berlaku dan penyelesaian sengketa',
                    body: (
                        <p>
                            Syarat ini tunduk pada hukum Republik Indonesia. Sengketa diupayakan diselesaikan secara musyawarah terlebih dahulu; bila tidak tercapai, melalui jalur
                            yang tersedia menurut peraturan perundang-undangan.
                        </p>
                    ),
                },
                {
                    id: 'perubahan',
                    title: 'Perubahan syarat',
                    body: <p>Perubahan material akan diberitahukan sebelum berlaku. Dengan tetap memakai Seatap setelah perubahan berlaku, Anda dianggap menyetujuinya.</p>,
                },
                { id: 'kontak', title: 'Hubungi kami', body: <CompanyContact /> },
            ]}
        />
    );
}

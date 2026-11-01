import { CompanyContact, LegalDocument, type LegalProps } from '@/components/public/legal-document';

/**
 * Kebijakan Privasi (UU No. 27/2022 tentang Pelindungan Data Pribadi). Isinya mengikuti praktik yang benar-benar
 * dijalankan aplikasi; ubah dokumen ini bila praktiknya berubah, lalu naikkan `seatap.legal.privacy_version`.
 */
export default function Privacy(props: LegalProps) {
    return (
        <LegalDocument
            {...props}
            title="Kebijakan Privasi"
            intro={
                <p>
                    Kebijakan ini menjelaskan data pribadi apa yang dikumpulkan Seatap, untuk apa, siapa yang dapat melihatnya, berapa lama disimpan, dan hak Anda atas data
                    tersebut, sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.
                </p>
            }
            sections={[
                {
                    id: 'penyelenggara',
                    title: 'Siapa kami',
                    body: (
                        <>
                            <p>
                                Seatap adalah platform untuk mencari, menyewa, dan mengelola kos. Untuk data yang dijelaskan di sini, Seatap bertindak sebagai pengendali data
                                pribadi.
                            </p>
                            <CompanyContact />
                        </>
                    ),
                },
                {
                    id: 'data',
                    title: 'Data yang kami kumpulkan',
                    body: (
                        <ul>
                            <li>
                                <strong>Akun:</strong> nama, email dan/atau nomor WhatsApp, kata sandi (disimpan dalam bentuk hash, tidak dapat dibaca siapa pun).
                            </li>
                            <li>
                                <strong>Profil penyewa:</strong> jenis kelamin, pekerjaan, kampus atau kantor, serta nama dan nomor kontak darurat. Kontak darurat dan tanggal lahir
                                disimpan terenkripsi.
                            </li>
                            <li>
                                <strong>Sewa:</strong> pengajuan sewa, kamar, masa sewa, tarif, tagihan, dan riwayat pembayaran (nominal, metode, waktu). Nomor kartu atau rekening{' '}
                                <em>tidak</em> kami simpan; pembayaran diproses langsung oleh Xendit.
                            </li>
                            <li>
                                <strong>Keluhan:</strong> isi keluhan, tanggapan, dan foto yang Anda unggah. Foto keluhan disimpan secara privat.
                            </li>
                            <li>
                                <strong>Pemilik kos:</strong> data properti, alamat, foto, kamar, pengeluaran, dan data akun pembayaran yang dikelola Xendit. Lokasi GPS di dalam
                                foto dihapus otomatis saat diunggah.
                            </li>
                            <li>
                                <strong>Data teknis:</strong> alamat IP, jenis peramban, dan waktu masuk, untuk keamanan akun dan pencegahan penyalahgunaan.
                            </li>
                        </ul>
                    ),
                },
                {
                    id: 'tujuan',
                    title: 'Tujuan dan dasar pemrosesan',
                    body: (
                        <ul>
                            <li>
                                <strong>Menjalankan layanan yang Anda minta</strong> (pelaksanaan perjanjian): membuat akun, meneruskan pengajuan sewa ke pemilik, menerbitkan
                                tagihan, memproses pembayaran, dan menangani keluhan.
                            </li>
                            <li>
                                <strong>Mengirim pemberitahuan</strong> tagihan, pengingat, dan status melalui WhatsApp atau email. Pemilik kos dapat mematikan pengingat tagihan
                                per properti.
                            </li>
                            <li>
                                <strong>Memenuhi kewajiban hukum</strong>, misalnya pencatatan transaksi keuangan.
                            </li>
                            <li>
                                <strong>Kepentingan yang sah</strong>: menjaga keamanan akun, mencegah penipuan, dan memverifikasi properti sebelum ditayangkan.
                            </li>
                        </ul>
                    ),
                },
                {
                    id: 'pembagian',
                    title: 'Siapa yang dapat melihat data Anda',
                    body: (
                        <>
                            <ul>
                                <li>
                                    <strong>Pemilik kos</strong> yang Anda ajukan atau tempati dapat melihat nama, kontak, profil, dan kontak darurat Anda selama penghunian
                                    berlangsung dan paling lama 12 bulan setelah sewa berakhir. Setelah itu hanya nama dan riwayat sewa yang tersisa.
                                </li>
                                <li>
                                    <strong>Xendit</strong> (penyedia jasa pembayaran berizin Bank Indonesia) untuk memproses pembayaran. Dana sewa masuk langsung ke akun
                                    pembayaran pemilik kos; Seatap tidak menampung dana.
                                </li>
                                <li>
                                    <strong>Meta (WhatsApp Business)</strong> untuk mengirim pemberitahuan ke nomor Anda.
                                </li>
                                <li>
                                    <strong>Penyedia infrastruktur</strong> (hosting server dan penyimpanan file, termasuk Cloudflare) yang memproses data atas perintah kami.
                                </li>
                                <li>
                                    <strong>Instansi berwenang</strong> bila diwajibkan oleh peraturan perundang-undangan.
                                </li>
                            </ul>
                            <p>
                                Kami <strong>tidak menjual</strong> data pribadi Anda dan tidak membagikannya untuk iklan pihak ketiga.
                            </p>
                            <p>
                                Sebagian penyedia di atas dapat menyimpan data di luar wilayah Indonesia. Kami hanya bekerja sama dengan penyedia yang menerapkan standar
                                pelindungan data yang setara atau lebih tinggi, sesuai Pasal 56 UU PDP.
                            </p>
                        </>
                    ),
                },
                {
                    id: 'penyimpanan',
                    title: 'Masa simpan',
                    body: (
                        <ul>
                            <li>Data akun disimpan selama akun aktif.</li>
                            <li>Kontak dan profil penghuni tidak lagi ditampilkan ke pemilik kos 12 bulan setelah sewa berakhir.</li>
                            <li>Akun penghuni yang dibuat pemilik tetapi tidak pernah diaktifkan dianonimkan 12 bulan setelah sewa terakhir berakhir.</li>
                            <li>Foto keluhan dihapus 12 bulan setelah keluhan selesai atau dibatalkan.</li>
                            <li>
                                Catatan transaksi (tagihan dan pembayaran) disimpan sesuai kewajiban pencatatan keuangan, paling lama 10 tahun, tanpa identitas bila akun telah
                                dihapus.
                            </li>
                        </ul>
                    ),
                },
                {
                    id: 'keamanan',
                    title: 'Keamanan',
                    body: (
                        <p>
                            Koneksi ke Seatap selalu terenkripsi (HTTPS). Data sensitif disimpan terenkripsi, akses dibatasi sesuai peran, akun admin wajib verifikasi dua langkah,
                            dan percobaan masuk dibatasi. Bila terjadi kegagalan pelindungan data pribadi, kami akan memberi tahu Anda dan lembaga yang berwenang paling lambat 3 ×
                            24 jam sesuai Pasal 46 UU PDP.
                        </p>
                    ),
                },
                {
                    id: 'hak',
                    title: 'Hak Anda',
                    body: (
                        <>
                            <ul>
                                <li>
                                    <strong>Mengakses dan mendapatkan salinan</strong> data Anda: menu Profil → Data &amp; privasi → <em>Unduh data saya</em>.
                                </li>
                                <li>
                                    <strong>Memperbaiki</strong> data yang tidak akurat melalui halaman profil.
                                </li>
                                <li>
                                    <strong>Menghapus akun</strong>: menu Profil → Data &amp; privasi → <em>Hapus akun</em>. Akun yang masih memiliki sewa berjalan atau tagihan
                                    belum lunas perlu diselesaikan terlebih dahulu.
                                </li>
                                <li>
                                    <strong>Menarik persetujuan</strong> dan <strong>mengajukan keberatan</strong> atas pemrosesan tertentu dengan menghubungi kami.
                                </li>
                            </ul>
                            <p>Permintaan yang dikirim lewat kontak di bawah kami tanggapi paling lambat 3 × 24 jam.</p>
                        </>
                    ),
                },
                {
                    id: 'cookie',
                    title: 'Cookie',
                    body: (
                        <p>
                            Seatap hanya memakai cookie yang diperlukan agar layanan berjalan: cookie sesi untuk menjaga Anda tetap masuk dan cookie keamanan untuk mencegah
                            pemalsuan permintaan. Kami tidak memakai cookie pelacak atau iklan.
                        </p>
                    ),
                },
                {
                    id: 'anak',
                    title: 'Pengguna di bawah umur',
                    body: <p>Pengguna yang belum berusia 18 tahun harus mendapat persetujuan orang tua atau wali sebelum membuat akun dan mengajukan sewa.</p>,
                },
                {
                    id: 'perubahan',
                    title: 'Perubahan kebijakan',
                    body: (
                        <p>
                            Bila kebijakan ini berubah secara material, kami akan memberi tahu melalui aplikasi atau email sebelum perubahan berlaku, dan meminta persetujuan ulang
                            bila diperlukan.
                        </p>
                    ),
                },
                { id: 'kontak', title: 'Hubungi kami', body: <CompanyContact /> },
            ]}
        />
    );
}

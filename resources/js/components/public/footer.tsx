import { Link, usePage } from '@inertiajs/react';
import { Logo } from '@/components/brand/logo';

const COLUMNS = [
    {
        title: 'Produk & Fitur',
        links: [
            ['Cari Kos Dekat Kampus', '/cari'],
            ['Kos Eksklusif', '/cari?eksklusif=1'],
            ['Bayar via QRIS & VA', '/#bantuan'],
            ['Sistem Tiket Keluhan', '/#cara-kerja'],
        ],
    },
    {
        title: 'Untuk Pemilik',
        links: [
            ['Daftarkan Properti Kos', '/daftar?peran=pemilik'],
            ['Dashboard Pemilik Kos', '/masuk'],
            ['Pengingat Tagihan via WhatsApp', '/#pemilik'],
            ['Pembukuan Otomatis', '/#pemilik'],
        ],
    },
    {
        title: 'Bantuan & Kontak',
        links: [
            ['Pusat Bantuan', '/#bantuan'],
            ['Syarat & Ketentuan', '/syarat-ketentuan'],
            ['Kebijakan Privasi', '/kebijakan-privasi'],
        ],
    },
];

/** Footer dari Figma: kartu membulat + logotype besar bergradasi di bawah. */
export function Footer() {
    const company = usePage().props.company;

    return (
        <footer className="relative overflow-hidden px-3 pt-16 pb-8 md:px-10 md:pb-12">
            <div className="relative z-10 mx-auto max-w-[1360px] rounded-[32px] border border-[#e1e1e1] bg-smoke px-6 py-10 shadow-[0_12px_40px_rgba(37,37,37,0.08)] md:px-16 md:py-14">
                <div className="grid gap-10 lg:grid-cols-[1.2fr_2fr]">
                    <div>
                        <Logo className="[&_img]:h-[30px] [&_svg]:h-[48px]" />
                        <p className="mt-6 max-w-[440px] text-[17px] leading-[1.54] font-medium text-ink">
                            Seatap membantu Anda mencari, menyewa, dan mengelola kos dalam satu tempat.
                        </p>
                    </div>
                    <div className="grid grid-cols-2 gap-8 sm:grid-cols-3">
                        {COLUMNS.map((column) => (
                            <div key={column.title}>
                                <h3 className="font-sans text-base font-semibold tracking-normal">{column.title}</h3>
                                <ul className="mt-4 space-y-3">
                                    {column.links.map(([label, href]) => (
                                        <li key={label}>
                                            <Link href={href} className="text-sm text-ink-2 transition-colors hover:text-ink">
                                                {label}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                </div>
                <div className="mt-10 flex flex-col gap-4 border-t border-[#bcbcbc] pt-6 text-sm md:flex-row md:items-center md:justify-between">
                    {/* Identitas penyelenggara (PP 80/2019 Pasal 13), diisi lewat SEATAP_COMPANY_* di .env. */}
                    <div className="text-ink">
                        <p>
                            © {new Date().getFullYear()} {company.legal_name ?? 'Seatap'}. Seluruh hak cipta dilindungi undang-undang.
                        </p>
                        {(company.address || company.pse_number) && (
                            <p className="mt-1 text-[13px] text-ink-2">
                                {[company.address, company.pse_number && `Terdaftar sebagai PSE: ${company.pse_number}`].filter(Boolean).join(' · ')}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-6 text-ink-2">
                        <Link href="/#bantuan" className="underline-offset-4 hover:underline">
                            Pusat Bantuan
                        </Link>
                        <Link href="/syarat-ketentuan" className="underline-offset-4 hover:underline">
                            Syarat & Ketentuan
                        </Link>
                        <Link href="/kebijakan-privasi" className="underline-offset-4 hover:underline">
                            Kebijakan Privasi
                        </Link>
                        <Link href="/kredit-foto" className="underline-offset-4 hover:underline">
                            Kredit Foto
                        </Link>
                        {company.whatsapp && (
                            <a href={`https://wa.me/${company.whatsapp}`} target="_blank" rel="noopener noreferrer" className="underline-offset-4 hover:underline">
                                WhatsApp Seatap
                            </a>
                        )}
                    </div>
                </div>
            </div>
            <img src="/images/brand/footer-wordmark.svg" alt="" aria-hidden="true" className="relative z-0 mx-auto mt-8 w-full max-w-[1119px] select-none md:mt-12" />
        </footer>
    );
}

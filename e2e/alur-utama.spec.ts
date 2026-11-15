import { expect, type Page, test } from '@playwright/test';

/**
 * Alur utama penyewa: daftar → cari → ajukan → disetujui pemilik → bayar → jadi penghuni → buat keluhan.
 * Pembayaran memakai gateway simulasi lokal (pengganti sandbox Xendit).
 */

const PASSWORD = 'Rahasia#123';
/** Akun pemilik di data demo (password sama); dipilih sesuai kos yang dibuka. */
const OWNER_PASSWORD = 'password1';
const ownerEmail = (firstName: string) => `${firstName.toLowerCase()}@seatap.test`;

async function login(page: Page, email: string, password: string) {
    await page.goto('/masuk');
    await page.getByLabel('Email atau nomor WhatsApp').fill(email);
    await page.getByLabel('Kata Sandi', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await page.waitForURL((url) => !url.pathname.startsWith('/masuk'));
}

/** Pilih opsi pada NativeSelect (Radix Select bertema) di dalam `scope`. */
async function choose(page: Page, trigger: ReturnType<Page['locator']>, option: string) {
    await trigger.click();
    await page.getByRole('option', { name: option, exact: true }).click();
}

test('alur utama: daftar sampai buat keluhan', async ({ page, context }, testInfo) => {
    const tag = testInfo.project.name.replace(/\W+/g, '').toLowerCase();
    const name = `Nadia Uji ${tag}`;
    const email = `nadia.${tag}.${Date.now()}@uji.seatap.test`;
    const complaintTitle = `Lampu kamar mandi mati (${tag})`;
    let propertyName = '';
    let owner = '';
    let gender = 'Perempuan';

    await test.step('Daftar sebagai pencari kos', async () => {
        await page.goto('/daftar');
        await expect(page.getByRole('radio', { name: 'Pencari Kos' })).toHaveAttribute('aria-checked', 'true');
        await page.getByLabel('Nama Lengkap').fill(name);
        await page.getByLabel('Email atau Nomor WhatsApp').fill(email);
        await page.getByLabel('Kata Sandi', { exact: true }).fill(PASSWORD);
        await page.getByLabel('Konfirmasi Kata Sandi').fill(PASSWORD);
        await page.getByRole('checkbox', { name: /Saya menyetujui/ }).check();
        await expect(page.getByText('Langkah 1 dari 3')).toBeVisible();
        await page.getByRole('button', { name: 'Daftar dan lanjut', exact: true }).click();

        // Akun baru wajib verifikasi OTP dulu. Di e2e pengiriman email belum tersambung, jadi kode tampil di halaman.
        await expect(page).toHaveURL(/\/verifikasi$/);
        await expect(page.getByRole('heading', { name: 'Cek email Anda' })).toBeVisible();
        const demo = page.getByText(/Kode untuk uji coba:/);
        await expect(demo).toBeVisible();
        const code = ((await demo.textContent()) ?? '').match(/\d{6}/)![0];
        await page.getByLabel(/Kode verifikasi/).fill(code);
        await expect(page.getByText('Terverifikasi').first()).toBeVisible();

        // Setelah verifikasi langsung ke halaman masuk; masuk pertama membuka langkah lanjutan (boleh dilewati).
        await expect(page).toHaveURL(/\/masuk$/);
        await expect(page.getByText('Akun Anda sudah terverifikasi. Silakan masuk.')).toBeVisible();
        await page.getByLabel('Email atau nomor WhatsApp').fill(email);
        await page.getByLabel('Kata Sandi', { exact: true }).fill(PASSWORD);
        await page.getByRole('button', { name: 'Masuk', exact: true }).click();
        await expect(page).toHaveURL(/\/mulai$/);
        await expect(page.getByRole('heading', { name: 'Kos seperti apa yang Anda cari?' })).toBeVisible();
        await page.getByRole('button', { name: 'Lewati semua' }).click();
        await expect(page).toHaveURL(/\/akun$/);
        await expect(page.getByRole('heading', { name: /Halo, Nadia/ })).toBeVisible();
    });

    await test.step('Cari kos dari akun', async () => {
        await page.getByPlaceholder('Area, kampus, atau kantor').fill('Depok');
        await page.getByRole('button', { name: 'Cari', exact: true }).click();
        await expect(page).toHaveURL(/\/akun\/cari\?lokasi=Depok/);
        await expect(page.getByRole('heading', { name: /kos ditemukan/ })).toBeVisible();
        // Data demo diacak tiap reset: pilih kos pertama yang masih punya kamar, bukan kos tertentu.
        await page.locator('a[href^="/kos/"]').first().click();
        await expect(page).toHaveURL(/\/kos\//);
        propertyName = (await page.getByRole('heading', { level: 1 }).textContent())!.trim();
        owner = ownerEmail(
            (await page
                .getByText(/^Dikelola oleh /)
                .first()
                .textContent())!
                .replace('Dikelola oleh ', '')
                .trim(),
        );
        gender = (await page
            .getByText(/^Kos (Putra|Putri|Campur)$/)
            .first()
            .textContent())!.includes('Putra')
            ? 'Laki-laki'
            : 'Perempuan';
    });

    await test.step('Ajukan sewa + lengkapi profil', async () => {
        await page.getByRole('button', { name: 'Ajukan Sewa' }).first().click();
        const sheet = page.getByRole('dialog', { name: 'Ajukan sewa' });
        await expect(sheet).toBeVisible();

        const tomorrow = new Date(Date.now() + 86_400_000).toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
        await sheet.getByLabel('Tanggal mulai sewa').fill(tomorrow);
        const selects = sheet.getByRole('combobox');
        await choose(page, selects.nth(1), gender);
        await choose(page, selects.nth(2), 'Mahasiswa');
        await sheet.getByPlaceholder('cth: Ibu Sari').fill('Ibu Nadia');
        await sheet.getByPlaceholder('08xxxxxxxxxx').fill('081234567890');
        await sheet.getByRole('button', { name: 'Kirim pengajuan' }).click();

        await expect(page).toHaveURL(/\/akun\/pengajuan/);
        await expect(page.getByText('Diajukan').first()).toBeVisible();
    });

    await test.step('Pemilik menyetujui pengajuan', async () => {
        await context.clearCookies();
        await login(page, owner, OWNER_PASSWORD);
        await expect(page).toHaveURL(/\/pemilik/);
        await page.goto('/pemilik/pengajuan');
        const card = page
            .locator('article, div')
            .filter({ hasText: name })
            .filter({ has: page.getByRole('button', { name: 'Setujui' }) })
            .last();
        await card.getByRole('button', { name: 'Setujui' }).click();

        const dialog = page.getByRole('dialog');
        await dialog
            .locator('button[type="button"]')
            .filter({ hasText: /^[A-Z]?-?\d+$/ })
            .first()
            .click();
        await dialog.getByRole('button', { name: 'Setujui & kirim tagihan' }).click();
        await expect(dialog).toBeHidden();
    });

    await test.step('Penyewa membayar tagihan pertama', async () => {
        await context.clearCookies();
        await login(page, email, PASSWORD);
        await page.goto('/akun/pengajuan');
        await expect(page.getByText(/Disetujui · Bayar sebelum/)).toBeVisible();
        await page.getByRole('link', { name: 'Bayar Sekarang' }).click();

        await expect(page).toHaveURL(/\/bayar\//);
        await page.getByRole('button', { name: 'Bayar Sekarang' }).click();
        await expect(page).toHaveURL(/\/simulasi-bayar\//);
        await page.getByRole('button', { name: /^Bayar Rp/ }).click();

        await expect(page).toHaveURL(/\/selesai$/);
        await expect(page.getByRole('heading', { name: 'Pembayaran berhasil' })).toBeVisible();
    });

    await test.step('Menjadi penghuni', async () => {
        await page.goto('/akun');
        await expect(page.getByText('Kamar Anda')).toBeVisible();
        await expect(page.getByText(propertyName).first()).toBeVisible();
    });

    await test.step('Membuat keluhan', async () => {
        await page.goto('/akun/keluhan/buat');
        await page.getByRole('radio', { name: 'Listrik', exact: true }).click();
        await page.getByPlaceholder('cth: AC bocor').fill(complaintTitle);
        await page.getByLabel('Deskripsi').fill('Lampu kamar mandi mati sejak semalam, sudah coba ganti bohlam.');
        await page.getByRole('button', { name: 'Kirim keluhan' }).click();

        await expect(page.getByText(complaintTitle)).toBeVisible();
        await expect(page.getByText('Menunggu').first()).toBeVisible();
    });

    await test.step('Pemilik menerima keluhan', async () => {
        await context.clearCookies();
        await login(page, owner, OWNER_PASSWORD);
        await page.goto('/pemilik/keluhan');
        await expect(page.getByText(complaintTitle)).toBeVisible();
    });
});

import { expect, type Page, test } from '@playwright/test';

/**
 * Responsif: tidak ada halaman yang meluber ke samping (scroll horizontal) dari HP 320 px sampai monitor 1920 px.
 * Elemen di dalam wadah yang memang bisa digeser (tabel, deret chip) tidak dihitung.
 */
const WIDTHS = [320, 390, 768, 1024, 1440, 1920];

async function login(page: Page, email: string) {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/masuk');
    await page.getByLabel('Email atau nomor WhatsApp').fill(email);
    await page.getByLabel('Kata Sandi', { exact: true }).fill('password1');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await page.waitForURL((url) => !url.pathname.startsWith('/masuk'));
}

async function overflowing(page: Page, paths: string[]) {
    const problems: string[] = [];
    for (const path of paths) {
        for (const width of WIDTHS) {
            await page.setViewportSize({ width, height: width < 768 ? 800 : 900 });
            await page.goto(path, { waitUntil: 'networkidle' });
            const extra = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
            if (extra > 1) problems.push(`${path} @${width}px meluber ${extra}px`);
        }
    }

    return problems;
}

test.describe('Responsif', () => {
    test.skip(({ browserName, isMobile }) => browserName !== 'chromium' || isMobile, 'Cukup sekali di Desktop Chrome');

    test('halaman publik', async ({ page }) => {
        await page.goto('/cari');
        const detail = await page.locator('a[href^="/kos/"]').first().getAttribute('href');
        expect(
            await overflowing(page, [
                '/',
                '/cari',
                '/cari?lokasi=Bogor',
                '/area/sekitar-ui-depok',
                detail ?? '/',
                '/masuk',
                '/daftar',
                '/kebijakan-privasi',
                '/syarat-ketentuan',
                '/kredit-foto',
            ]),
        ).toEqual([]);
    });

    test('dashboard penghuni', async ({ page }) => {
        await login(page, 'dimas@seatap.test');
        expect(
            await overflowing(page, [
                '/akun',
                '/akun/kamar',
                '/akun/tagihan',
                '/akun/keluhan',
                '/akun/keluhan/buat',
                '/akun/profil',
                '/akun/pesan',
                '/akun/cari',
                '/akun/pengajuan',
                '/akun/favorit',
                '/mulai',
            ]),
        ).toEqual([]);
    });

    test('dashboard pemilik', async ({ page }) => {
        await login(page, 'sri@seatap.test');
        await page.goto('/pemilik/properti');
        const property = await page.locator('a[href^="/pemilik/properti/"]:not([href$="tambah"])').first().getAttribute('href');
        expect(
            await overflowing(page, [
                '/pemilik',
                property ?? '/pemilik',
                '/pemilik/kamar',
                '/pemilik/pengajuan',
                '/pemilik/penghuni',
                '/pemilik/tagihan',
                '/pemilik/keluhan',
                '/pemilik/laporan',
                '/pemilik/akun',
                '/pemilik/pesan',
                '/pemilik/properti/tambah',
                '/pemilik/pengeluaran',
                '/pemilik/penghuni/tambah',
                '/pemilik/pembayaran',
            ]),
        ).toEqual([]);
    });
});

import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, test } from '@playwright/test';

/**
 * Pemindaian aksesibilitas otomatis (WCAG 2.1 AA, axe-core) pada halaman utama setiap peran.
 * Hanya di Desktop Chrome: aturan axe tidak bergantung pada mesin browser.
 */

async function login(page: Page, email: string) {
    await page.goto('/masuk');
    await page.getByLabel('Email atau nomor WhatsApp').fill(email);
    await page.getByLabel('Kata Sandi', { exact: true }).fill('password1');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await page.waitForURL((url) => !url.pathname.startsWith('/masuk'));
}

async function scan(page: Page, path: string) {
    await page.goto(path);
    await page.waitForLoadState('networkidle');
    // Tunggu animasi masuk selesai agar kontras tidak diukur saat elemen masih transparan.
    await page.waitForTimeout(1500);
    const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const summary = result.violations.map(
        (v) =>
            `${v.impact} · ${v.id} (${v.nodes.length}×): ${v.help}\n    ${v.nodes
                .slice(0, 3)
                .map((n) => n.target.join(' '))
                .join('\n    ')}`,
    );
    console.log(`[a11y] ${path}: ${result.violations.length} pelanggaran${summary.length ? '\n  ' + summary.join('\n  ') : ''}`);

    return result.violations;
}

test.describe('Aksesibilitas', () => {
    test.skip(({ browserName, isMobile }) => browserName !== 'chromium' || isMobile, 'Cukup sekali di Desktop Chrome');

    test('halaman publik', async ({ page }) => {
        const slug = await page.request.get('/cari').then(async (r) => (await r.text()).match(/\/kos\/([a-z0-9-]+)/)?.[1]);
        const all = [];
        for (const path of [
            '/',
            '/cari',
            '/area/sekitar-ui-depok',
            `/kos/${slug}`,
            '/masuk',
            '/daftar',
            '/lupa-kata-sandi',
            '/kredit-foto',
            '/kebijakan-privasi',
            '/syarat-ketentuan',
        ]) {
            all.push(...(await scan(page, path)));
        }
        expect(all.filter((v) => v.impact === 'critical' || v.impact === 'serious')).toEqual([]);
    });

    test('dashboard penghuni', async ({ page }) => {
        await login(page, 'dimas@seatap.test');
        const all = [];
        for (const path of ['/akun', '/akun/kamar', '/akun/tagihan', '/akun/keluhan', '/akun/keluhan/buat', '/akun/profil']) {
            all.push(...(await scan(page, path)));
        }
        expect(all.filter((v) => v.impact === 'critical' || v.impact === 'serious')).toEqual([]);
    });

    test('dashboard pemilik', async ({ page }) => {
        await login(page, 'sri@seatap.test');
        const all = [];
        for (const path of [
            '/pemilik',
            '/pemilik/properti',
            '/pemilik/kamar',
            '/pemilik/pengajuan',
            '/pemilik/penghuni',
            '/pemilik/tagihan',
            '/pemilik/keluhan',
            '/pemilik/laporan',
            '/pemilik/penghuni/impor',
            '/pemilik/pembayaran',
        ]) {
            all.push(...(await scan(page, path)));
        }
        expect(all.filter((v) => v.impact === 'critical' || v.impact === 'serious')).toEqual([]);
    });
});

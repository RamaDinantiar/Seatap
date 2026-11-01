import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { expect, test } from '@playwright/test';

/**
 * Halaman publik di koneksi 4G lambat + HP Android kelas menengah (TRD 14):
 * LCP ≤ 2,5 detik, CLS ≤ 0,1, JS awal ≤ 200 KB gzip.
 * Profil = "Slow 4G" Lighthouse: 1,6 Mbps turun, 750 Kbps naik, RTT 150 ms, CPU 4× lebih lambat.
 * Diakses lewat proxy gzip (:8011) agar ukuran unduhan setara server produksi; tanpa CDN/HTTP2, jadi angka di sini
 * masih sedikit lebih buruk dari produksi.
 */

test.use({ baseURL: 'http://127.0.0.1:8011' });

const PAGES = [
    ['Beranda', '/'],
    ['Cari kos', '/cari?lokasi=Depok'],
    ['Detail kos', null],
    ['Masuk', '/masuk'],
    ['Daftar', '/daftar'],
] as const;

test.describe('Koneksi 4G lambat (Android menengah)', () => {
    test.beforeEach(({ browserName }, info) => {
        test.skip(browserName !== 'chromium' || !info.project.name.startsWith('Android'), 'Throttling jaringan & CPU hanya tersedia di Chromium; dijalankan di profil Android.');
    });

    for (const [label, path] of PAGES) {
        test(`${label}: LCP, CLS, dan ukuran JS`, async ({ page }, testInfo) => {
            let url = path as string | null;

            if (!url) {
                await page.goto('/cari');
                url = (await page.locator('a[href^="/kos/"]').first().getAttribute('href'))!;
            }

            const cdp = await page.context().newCDPSession(page);
            await cdp.send('Network.enable');
            await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
            await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: (1.6 * 1024 * 1024) / 8, uploadThroughput: (750 * 1024) / 8 });
            await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });

            // Hanya JS yang diunduh sampai event load ("JS awal"); peta yang dimuat belakangan tidak dihitung.
            const scripts = new Set<string>();
            let loaded = false;
            page.on('load', () => (loaded = true));
            page.on('response', (r) => {
                if (!loaded && r.request().resourceType() === 'script' && r.url().includes('/build/')) scripts.add(new URL(r.url()).pathname);
            });

            await page.addInitScript(() => {
                const w = window as unknown as { __lcp: number; __cls: number };
                w.__lcp = 0;
                w.__cls = 0;
                new PerformanceObserver((list) => {
                    for (const e of list.getEntries()) w.__lcp = e.startTime;
                }).observe({ type: 'largest-contentful-paint', buffered: true });
                new PerformanceObserver((list) => {
                    for (const e of list.getEntries() as unknown as { value: number; hadRecentInput: boolean }[]) if (!e.hadRecentInput) w.__cls += e.value;
                }).observe({ type: 'layout-shift', buffered: true });
            });

            const started = Date.now();
            await page.goto(url, { waitUntil: 'load', timeout: 90_000 });
            const loadMs = Date.now() - started;
            await page.waitForTimeout(1500);
            const { lcp, cls } = await page.evaluate(() => {
                const w = window as unknown as { __lcp: number; __cls: number };

                return { lcp: w.__lcp, cls: w.__cls };
            });

            const jsGzipKb = [...scripts].reduce((sum, p) => sum + gzipSync(readFileSync(`public${p}`)).length, 0) / 1024;
            const report = `LCP ${(lcp / 1000).toFixed(2)} s · CLS ${cls.toFixed(3)} · JS awal ${jsGzipKb.toFixed(0)} KB gzip · load ${(loadMs / 1000).toFixed(1)} s`;
            testInfo.annotations.push({ type: 'metrik', description: report });
            console.log(`[4G lambat] ${label}: ${report}`);

            expect.soft(lcp, `LCP ${label}`).toBeLessThanOrEqual(2500);
            expect.soft(cls, `CLS ${label}`).toBeLessThanOrEqual(0.1);
            expect.soft(jsGzipKb, `JS awal ${label} (KB gzip)`).toBeLessThanOrEqual(200);
        });
    }
});

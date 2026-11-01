import { defineConfig, devices } from '@playwright/test';

/**
 * Uji end-to-end Seatap (Implementation Plan 6 · End-to-end).
 * Server terpisah di :8010 dengan database `database/e2e.sqlite` yang di-reset + diisi data demo setiap kali,
 * sehingga data pengembangan lokal tidak tersentuh. Jalankan: `npm run test:e2e` (build aset dulu: `npm run build`).
 */
export default defineConfig({
    testDir: './e2e',
    timeout: 120_000,
    expect: { timeout: 10_000 },
    fullyParallel: false,
    workers: 1, // SQLite + alur yang mengubah data: jalankan berurutan.
    retries: process.env.CI ? 1 : 0,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL: 'http://127.0.0.1:8010',
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },
    projects: [
        { name: 'Desktop Chrome', use: { ...devices['Desktop Chrome'] } },
        { name: 'Desktop Safari', use: { ...devices['Desktop Safari'] } },
        // Android kelas menengah (layar 412 px, Chrome mobile).
        { name: 'Android (Pixel 7)', use: { ...devices['Pixel 7'] } },
        // iPhone dengan mesin WebKit (setara Safari iOS).
        { name: 'iPhone 14', use: { ...devices['iPhone 14'] } },
    ],
    webServer: [
        {
            command:
                'touch database/e2e.sqlite && php artisan cache:clear --env=e2e && php artisan migrate:fresh --seed --force --env=e2e && php artisan serve --env=e2e --host=127.0.0.1 --port=8010',
            url: 'http://127.0.0.1:8010/masuk',
            reuseExistingServer: false,
            timeout: 180_000,
            stdout: 'ignore',
            stderr: 'pipe',
        },
        // Server SSR Inertia: tanpanya halaman publik dirender di browser dan uji 4G gagal (LCP ±2× lebih lambat).
        // Jalankan `npm run build:ssr` lebih dulu setelah mengubah frontend.
        { command: 'php artisan inertia:start-ssr --env=e2e', url: 'http://127.0.0.1:13714/health', reuseExistingServer: true, timeout: 60_000 },
        // Proxy gzip untuk uji performa (meniru kompresi server produksi).
        { command: 'node e2e/support/gzip-proxy.mjs', url: 'http://127.0.0.1:8011/masuk', reuseExistingServer: false, timeout: 60_000 },
    ],
});

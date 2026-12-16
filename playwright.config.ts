import { defineConfig, devices } from '@playwright/test';

const database = process.env.E2E_DB ?? 'monevia_e2e';
const port = 8001;

export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    globalSetup: './tests/e2e/global-setup.ts',
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
        trace: 'on-first-retry',
    },
    projects: [
        { name: 'mobile', use: { ...devices['Pixel 5'], viewport: { width: 360, height: 640 } } },
        { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    ],
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${port}`,
        url: `http://127.0.0.1:${port}/login`,
        reuseExistingServer: !process.env.CI,
        // Variabel lingkungan nyata mengalahkan isi .env (aman di Windows maupun Linux)
        env: { APP_ENV: 'e2e', APP_DEBUG: 'false', APP_URL: `http://127.0.0.1:${port}`, DB_DATABASE: database },
    },
});
import { expect, test, type Page } from '@playwright/test';

async function login(page: Page) {
    await page.goto('/_e2e/login');
    await expect(page).toHaveURL(/\/dashboard/);
}

/** Membuka Select shadcn lewat label-nya, lalu memilih opsi. Butuh Label htmlFor + SelectTrigger id. */
async function choose(page: Page, label: string, option: string | RegExp) {
    await page.getByLabel(label).click();
    await page.getByRole('option', { name: option }).click();
}

test.beforeEach(async ({ page }) => {
    await login(page);
});

test.describe('navigasi mobile', () => {
    test.skip(({ isMobile }) => !isMobile, 'Hanya untuk tampilan mobile');

    test('bottom navigation memberi akses ke area utama dan tombol catat', async ({ page }) => {
        const nav = page.getByRole('navigation', { name: 'Navigasi utama' });

        await expect(nav).toBeVisible();
        await expect(nav.getByRole('link', { name: 'Catat transaksi' })).toBeVisible();

        await nav.getByRole('link', { name: 'Transaksi', exact: true }).click();
        await expect(page).toHaveURL(/\/transactions$/);

        await nav.getByRole('link', { name: 'Anggaran' }).click();
        await expect(page).toHaveURL(/\/budgets$/);

        await nav.getByRole('button', { name: 'Lainnya' }).click();
        await page.getByRole('link', { name: 'Laporan', exact: true }).click();
        await expect(page).toHaveURL(/\/reports/);
    });

    test('tombol catat membuka form transaksi', async ({ page }) => {
        await page.getByRole('navigation', { name: 'Navigasi utama' }).getByRole('link', { name: 'Catat transaksi' }).click();
        await expect(page).toHaveURL(/\/transactions\/create$/);
    });
});

test.describe('tata letak', () => {
    const paths = [
        '/dashboard',
        '/accounts',
        '/transactions',
        '/transactions/create',
        '/budgets',
        '/savings',
        '/loans',
        '/reports',
        '/settings/financial-cycle',
    ];

    for (const path of paths) {
        test(`${path} tidak menimbulkan scroll horizontal`, async ({ page }) => {
            await page.goto(path);

            const overflow = await page.evaluate(
                () => document.documentElement.scrollWidth > document.documentElement.clientWidth,
            );

            expect(overflow).toBe(false);
        });
    }
});

test('alur PRD: rekening, pengeluaran, dashboard, dan laporan konsisten', async ({ page }) => {
    await page.goto('/accounts');

    await page.getByLabel('Nama Rekening').fill('BCA');
    await choose(page, 'Jenis', 'Bank');
    await page.getByLabel('Saldo Awal').fill('5000000');
    await page.getByRole('button', { name: 'Simpan Rekening' }).click();
    await expect(page.getByText('BCA').first()).toBeVisible();

    await page.getByLabel('Nama Rekening').fill('Cash');
    await choose(page, 'Jenis', 'Tunai');
    await page.getByLabel('Saldo Awal').fill('350000');
    await page.getByRole('button', { name: 'Simpan Rekening' }).click();
    await expect(page.getByText('Cash').first()).toBeVisible();

    await page.goto('/transactions/create');
    await page.getByLabel('Nominal').fill('25000');
    await choose(page, 'Dari Rekening', /^BCA/);
    await choose(page, 'Kategori', 'Bensin');
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();

    await expect(page).toHaveURL(/\/transactions$/);
    await expect(page.getByText('-Rp 25.000')).toBeVisible();

    // 5.000.000 + 350.000 - 25.000
    await page.goto('/dashboard');
    await expect(page.getByText('Rp 5.325.000').first()).toBeVisible();

    await page.goto('/reports');
    await expect(page.getByText('Cocok')).toBeVisible();
});

test('PWA: manifest valid dan service worker aktif', async ({ page }) => {
    // Membutuhkan build produksi (`npm run build`) dan tidak ada file public/hot
    const href = await page.locator('link[rel="manifest"]').getAttribute('href');
    const manifest = await (await page.request.get(href!)).json();

    expect(manifest.display).toBe('standalone');

    await expect
        .poll(() => page.evaluate(async () => Boolean(await navigator.serviceWorker.getRegistration('/'))), { timeout: 15_000 })
        .toBe(true);
});
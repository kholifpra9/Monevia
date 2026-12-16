import { execSync } from 'node:child_process';

export default async function globalSetup() {
    execSync('php artisan migrate:fresh --force', {
        stdio: 'inherit',
        env: { ...process.env, APP_ENV: 'e2e', DB_DATABASE: process.env.E2E_DB ?? 'monevia_e2e' },
    });
}
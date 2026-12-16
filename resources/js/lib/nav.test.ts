import { describe, expect, it } from 'vitest';

import { isActive, pathOf } from './nav';

describe('pathOf', () => {
    it('strips the query string and the hash', () => {
        expect(pathOf('/transactions?type=expense')).toBe('/transactions');
        expect(pathOf('/reports#top')).toBe('/reports');
        expect(pathOf('/dashboard')).toBe('/dashboard');
    });
});

describe('isActive', () => {
    it('matches the exact page and its sub pages', () => {
        expect(isActive('/transactions', '/transactions')).toBe(true);
        expect(isActive('/transactions?type=expense', '/transactions')).toBe(true);
        expect(isActive('/transactions/3b1f/edit', '/transactions')).toBe(true);
    });

    it('does not match a different page that merely shares a prefix', () => {
        expect(isActive('/transactionsx', '/transactions')).toBe(false);
        expect(isActive('/budgets', '/dashboard')).toBe(false);
    });
});
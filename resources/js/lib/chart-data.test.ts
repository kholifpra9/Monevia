import { describe, expect, it } from 'vitest';

import { topWithOthers } from './chart-data';

const items = (count: number) => Array.from({ length: count }, (_, i) => ({ label: `K${i + 1}`, value: 10 }));

describe('topWithOthers', () => {
    it('returns the items untouched when they fit', () => {
        expect(topWithOthers(items(7))).toHaveLength(7);
    });

    it('merges the tail into "Lainnya" and keeps the total', () => {
        const result = topWithOthers(items(10));

        expect(result).toHaveLength(8);
        expect(result[7]).toEqual({ label: 'Lainnya', value: 30 });
        expect(result.reduce((sum, i) => sum + i.value, 0)).toBe(100);
    });
});
export interface ChartItem {
    label: string;
    value: number;
}

/** Gabungkan item terkecil menjadi "Lainnya" agar grafik tetap terbaca. */
export function topWithOthers(items: ChartItem[], limit = 7): ChartItem[] {
    if (items.length <= limit) return items;

    const head = items.slice(0, limit);
    const rest = items.slice(limit).reduce((sum, item) => sum + item.value, 0);

    return [...head, { label: 'Lainnya', value: rest }];
}
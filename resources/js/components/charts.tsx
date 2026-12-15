import { formatRupiah, formatShortDate } from '@/lib/format';
import type { TrendPoint } from '@/types/finance';

const COLORS = ['#2563eb', '#16a34a', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d'];

export const chartColor = (index: number): string => COLORS[index % COLORS.length];

export interface ChartItem {
    label: string;
    value: number;
}

/** Gabungkan item terkecil menjadi "Lainnya" agar grafik tetap terbaca. */
export function topWithOthers(items: ChartItem[], limit = 7): ChartItem[] {
    if (items.length <= limit) return items;

    const head = items.slice(0, limit);
    const rest = items.slice(limit).reduce((sum, i) => sum + i.value, 0);

    return [...head, { label: 'Lainnya', value: rest }];
}

export function DonutChart({ items, label }: { items: ChartItem[]; label: string }) {
    const total = items.reduce((sum, i) => sum + i.value, 0);

    if (total <= 0) return null;

    const radius = 40;
    const circumference = 2 * Math.PI * radius;
    let offset = 0;

    return (
        <svg viewBox="0 0 100 100" className="size-40 shrink-0 -rotate-90" role="img" aria-label={label}>
            {items.map((item, i) => {
                const length = (item.value / total) * circumference;
                const circle = (
                    <circle
                        key={item.label}
                        cx="50"
                        cy="50"
                        r={radius}
                        fill="none"
                        stroke={chartColor(i)}
                        strokeWidth="14"
                        strokeDasharray={`${length} ${circumference - length}`}
                        strokeDashoffset={-offset}
                    />
                );
                offset += length;

                return circle;
            })}
        </svg>
    );
}

export function Legend({ items }: { items: (ChartItem & { share?: number })[] }) {
    return (
        <ul className="flex min-w-0 flex-1 flex-col gap-1 text-sm">
            {items.map((item, i) => (
                <li key={item.label} className="flex items-center justify-between gap-3">
                    <span className="flex min-w-0 items-center gap-2">
                        <span className="size-3 shrink-0 rounded-sm" style={{ backgroundColor: chartColor(i) }} />
                        <span className="truncate">{item.label}</span>
                    </span>
                    <span className="shrink-0 tabular-nums text-muted-foreground">
                        {formatRupiah(item.value)}
                        {item.share !== undefined ? ` · ${item.share}%` : ''}
                    </span>
                </li>
            ))}
        </ul>
    );
}

/** Daftar batang horizontal; nominal dan persentase selalu tampil di samping batang. */
export function BarList({ items }: { items: (ChartItem & { share?: number })[] }) {
    const max = Math.max(1, ...items.map((i) => i.value));

    return (
        <ul className="flex flex-col gap-3">
            {items.map((item, i) => (
                <li key={item.label} className="flex flex-col gap-1">
                    <div className="flex items-center justify-between gap-3 text-sm">
                        <span className="truncate">{item.label}</span>
                        <span className="shrink-0 tabular-nums">
                            {formatRupiah(item.value)}
                            {item.share !== undefined ? ` · ${item.share}%` : ''}
                        </span>
                    </div>
                    <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full"
                            style={{ width: `${(item.value / max) * 100}%`, backgroundColor: chartColor(i) }}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}

export function TrendChart({ points }: { points: TrendPoint[] }) {
    const width = 300;
    const height = 120;
    const pad = 8;
    const max = Math.max(1, ...points.flatMap((p) => [p.income, p.expense]));

    const x = (i: number) =>
        pad + (points.length === 1 ? (width - 2 * pad) / 2 : (i * (width - 2 * pad)) / (points.length - 1));
    const y = (value: number) => height - pad - (value / max) * (height - 2 * pad);
    const line = (key: 'income' | 'expense') => points.map((p, i) => `${x(i)},${y(p[key])}`).join(' ');

    return (
        <div className="flex flex-col gap-3">
            <svg viewBox={`0 0 ${width} ${height}`} className="w-full" role="img" aria-label="Tren pemasukan dan pengeluaran">
                <polyline points={line('income')} fill="none" stroke="#16a34a" strokeWidth="2" />
                <polyline points={line('expense')} fill="none" stroke="#dc2626" strokeWidth="2" />
                {points.map((p, i) => (
                    <g key={p.start}>
                        <circle cx={x(i)} cy={y(p.income)} r="2.5" fill="#16a34a" />
                        <circle cx={x(i)} cy={y(p.expense)} r="2.5" fill="#dc2626" />
                    </g>
                ))}
            </svg>

            <div className="flex items-center gap-4 text-xs text-muted-foreground">
                <span className="flex items-center gap-1">
                    <span className="size-2 rounded-full bg-green-600" /> Pemasukan
                </span>
                <span className="flex items-center gap-1">
                    <span className="size-2 rounded-full bg-red-600" /> Pengeluaran
                </span>
            </div>

            <div className="overflow-x-auto">
                <table className="w-full text-xs">
                    <thead>
                        <tr className="text-left text-muted-foreground">
                            <th className="pb-1 font-medium">Periode</th>
                            <th className="pb-1 text-right font-medium">Pemasukan</th>
                            <th className="pb-1 text-right font-medium">Pengeluaran</th>
                            <th className="pb-1 text-right font-medium">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        {points.map((p) => (
                            <tr key={p.start} className="border-t">
                                <td className="py-1">{formatShortDate(p.start)}</td>
                                <td className="py-1 text-right tabular-nums">{formatRupiah(p.income)}</td>
                                <td className="py-1 text-right tabular-nums">{formatRupiah(p.expense)}</td>
                                <td className={`py-1 text-right tabular-nums ${p.net < 0 ? 'text-red-600' : ''}`}>
                                    {formatRupiah(p.net)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
import { Card, CardContent } from '@/components/ui/card';
import { formatRupiah } from '@/lib/format';
import type { BudgetItem } from '@/types/finance';

// Ambang warna hanya untuk tampilan
function barColor(progress: number): string {
    if (progress > 100) return 'bg-red-600';
    if (progress >= 80) return 'bg-amber-500';
    return 'bg-primary';
}

export function BudgetItemRow({ item }: { item: BudgetItem }) {
    const width = Math.min(Math.max(item.progress, 0), 100);

    return (
        <Card>
            <CardContent className="flex flex-col gap-2 py-3">
                <div className="flex items-center justify-between gap-3">
                    <p className="font-medium">{item.category_name}</p>
                    <p className="text-sm tabular-nums text-muted-foreground">
                        {formatRupiah(item.used)} / {formatRupiah(item.budget)}
                    </p>
                </div>

                <div
                    className="h-2 w-full overflow-hidden rounded-full bg-muted"
                    role="progressbar"
                    aria-valuenow={Math.min(item.progress, 100)}
                    aria-valuemin={0}
                    aria-valuemax={100}
                >
                    <div className={`h-full ${barColor(item.progress)}`} style={{ width: `${width}%` }} />
                </div>

                <div className="flex items-center justify-between text-xs">
                    <span className="text-muted-foreground">{item.progress}%</span>
                    {item.overbudget > 0 ? (
                        <span className="font-medium text-red-600">Lewat {formatRupiah(item.overbudget)}</span>
                    ) : (
                        <span className="text-muted-foreground">Sisa {formatRupiah(item.remaining)}</span>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
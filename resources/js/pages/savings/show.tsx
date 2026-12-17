import { Head, Link } from '@inertiajs/react';

import { FundMovementForm } from '@/components/fund-movement-form';
import { ProgressBar } from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatRupiah } from '@/lib/format';
import {
    FUND_ENTRY_LABELS,
    type FundEntry,
    type MovementOption,
    type Paginated,
    type SavingsFundSummary,
} from '@/types/finance';
import { FundSettingsCard } from '@/components/fund-settings-card';

interface Props {
    fund: SavingsFundSummary;
    held_by_account: { id: string; name: string; held: number }[];
    allocate_options: MovementOption[];
    release_options: MovementOption[];
    entries: Paginated<FundEntry>;
    fund_status: 'active' | 'archived';
}

export default function SavingsShow({ fund, held_by_account, allocate_options, release_options, entries, fund_status }: Props) {
    return (
        <>
            <Head title={fund.name} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm font-medium text-muted-foreground">{fund.name}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <p className="text-3xl font-semibold tabular-nums">{formatRupiah(fund.balance)}</p>

                        {fund.target_amount > 0 && (
                            <div className="flex flex-col gap-1">
                                <ProgressBar value={fund.target_progress} label="Progres target" />
                                <p className="text-xs text-muted-foreground">
                                    {fund.target_progress}% dari target {formatRupiah(fund.target_amount)}
                                </p>
                            </div>
                        )}

                        {fund.monthly_target > 0 && (
                            <div className="flex flex-col gap-1">
                                <ProgressBar value={fund.contribution_progress} label="Kontribusi periode ini" />
                                <p className="text-xs text-muted-foreground">
                                    Target periode ini {formatRupiah(fund.monthly_target)} · terkumpul{' '}
                                    {formatRupiah(fund.contributed)} · sisa {formatRupiah(fund.contribution_remaining)}
                                </p>
                            </div>
                        )}

                        {held_by_account.length > 0 && (
                            <div className="flex flex-col gap-1 text-sm">
                                <p className="text-xs font-medium text-muted-foreground">Tersimpan di</p>
                                {held_by_account.map((a) => (
                                    <div key={a.id} className="flex items-center justify-between">
                                        <span>{a.name}</span>
                                        <span className="tabular-nums">{formatRupiah(a.held)}</span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {fund_status !== 'archived' && (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <FundMovementForm fundId={fund.id} mode="allocate" options={allocate_options} />
                        <FundMovementForm fundId={fund.id} mode="release" options={release_options} />
                    </div>
                )}

                <FundSettingsCard fund={fund} status={fund_status} />

                <section className="flex flex-col gap-2">
                    <h2 className="text-lg font-semibold">Riwayat</h2>

                    {entries.data.length === 0 && <p className="text-sm text-muted-foreground">Belum ada aktivitas.</p>}

                    {entries.data.map((e) => (
                        <Card key={e.id}>
                            <CardContent className="flex items-center justify-between gap-3 py-3">
                                <div className="min-w-0">
                                    <p className="font-medium">{FUND_ENTRY_LABELS[e.kind]}</p>
                                    <p className="truncate text-xs text-muted-foreground">
                                        {e.transaction_date} · {e.account}
                                        {e.notes ? ` · ${e.notes}` : ''}
                                    </p>
                                </div>
                                <p
                                    className={`shrink-0 font-semibold tabular-nums ${
                                        e.entry_type === 'allocation' ? 'text-green-600' : 'text-red-600'
                                    }`}
                                >
                                    {e.entry_type === 'allocation' ? '+' : '-'}
                                    {formatRupiah(e.amount)}
                                </p>
                            </CardContent>
                        </Card>
                    ))}

                    {entries.last_page > 1 && (
                        <div className="flex items-center justify-between pt-2">
                            {entries.prev_page_url ? (
                                <Button variant="outline" asChild>
                                    <Link href={entries.prev_page_url}>Sebelumnya</Link>
                                </Button>
                            ) : (
                                <Button variant="outline" disabled>
                                    Sebelumnya
                                </Button>
                            )}
                            <span className="text-sm text-muted-foreground">
                                {entries.current_page} / {entries.last_page}
                            </span>
                            {entries.next_page_url ? (
                                <Button variant="outline" asChild>
                                    <Link href={entries.next_page_url}>Berikutnya</Link>
                                </Button>
                            ) : (
                                <Button variant="outline" disabled>
                                    Berikutnya
                                </Button>
                            )}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

SavingsShow.layout = {
    breadcrumbs: [
        {
            title: 'Tabungan',
            href: '/savings',
        },
        {
            title: 'Detail Dana',
            href: '/savings',
        },
    ],
};
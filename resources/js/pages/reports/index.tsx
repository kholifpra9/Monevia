import { Head, Link } from '@inertiajs/react';

import { BudgetItemRow } from '@/components/budget-item-row';
import { BarList, DonutChart, Legend, TrendChart, topWithOthers } from '@/components/charts';
import { LoanStatusBadge } from '@/components/loan-status-badge';
import { ProgressBar } from '@/components/progress-bar';
import { rangeQuery, ReportRangeSelector } from '@/components/report-range-selector';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatRupiah, formatShortDate } from '@/lib/format';
import { ACCOUNT_TYPE_LABELS, type ReportData } from '@/types/finance';

function Stat({ label, value, tone }: { label: string; value: number; tone?: 'positive' | 'negative' }) {
    const color = tone === 'positive' ? 'text-green-600' : tone === 'negative' ? 'text-red-600' : '';

    return (
        <Card>
            <CardHeader className="pb-1">
                <CardTitle className="text-xs font-medium text-muted-foreground">{label}</CardTitle>
            </CardHeader>
            <CardContent>
                <p className={`text-lg font-semibold tabular-nums ${color}`}>{formatRupiah(value)}</p>
            </CardContent>
        </Card>
    );
}

function Row({ label, value, strong }: { label: string; value: string; strong?: boolean }) {
    return (
        <div className={`flex items-center justify-between gap-3 text-sm ${strong ? 'font-semibold' : ''}`}>
            <span className={strong ? '' : 'text-muted-foreground'}>{label}</span>
            <span className="tabular-nums">{value}</span>
        </div>
    );
}

function signed(amount: number): string {
    return `${amount > 0 ? '+' : amount < 0 ? '-' : ''}${formatRupiah(Math.abs(amount))}`;
}

function ExportLink({ href, children }: { href: string; children: React.ReactNode }) {
    // Unduhan file: tautan biasa, bukan navigasi Inertia
    return (
        <a href={href} className="text-sm text-primary hover:underline">
            {children}
        </a>
    );
}

function CategoryBlock({ title, data, kind }: { title: string; data: ReportData['categories']['expense']; kind: 'expense' | 'income' }) {
    const items = data.items.map((i) => ({ label: i.name, value: i.amount, share: i.share }));
    const chart = topWithOthers(items);

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center justify-between text-base">
                    <span>{title}</span>
                    <span className="tabular-nums">{formatRupiah(data.total)}</span>
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {items.length === 0 && <p className="text-sm text-muted-foreground">Tidak ada data pada rentang ini.</p>}

                {kind === 'expense' && items.length > 0 && (
                    <div className="flex flex-col items-center gap-4 sm:flex-row">
                        <DonutChart items={chart} label="Komposisi pengeluaran" />
                        <Legend items={chart} />
                    </div>
                )}

                {items.length > 0 && <BarList items={items} />}
            </CardContent>
        </Card>
    );
}

export default function ReportsIndex({
    range,
    overview,
    reconciliation,
    categories,
    accounts,
    trend,
    budget,
    loans,
    savings,
}: ReportData) {
    const query = rangeQuery(range);
    const p = overview.position;

    return (
        <>
            <Head title="Laporan" />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
                <ReportRangeSelector range={range} />

                <Tabs defaultValue="summary">
                    <TabsList className="grid w-full grid-cols-5">
                        <TabsTrigger value="summary">Ringkasan</TabsTrigger>
                        <TabsTrigger value="categories">Kategori</TabsTrigger>
                        <TabsTrigger value="accounts">Rekening</TabsTrigger>
                        <TabsTrigger value="plans">Rencana</TabsTrigger>
                        <TabsTrigger value="loans">Pinjaman</TabsTrigger>
                    </TabsList>

                    {/* RINGKASAN */}
                    <TabsContent value="summary" className="flex flex-col gap-6 pt-4">
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <Stat label="Pemasukan" value={overview.income} tone="positive" />
                            <Stat label="Pengeluaran" value={overview.expense} tone="negative" />
                            <Stat label="Arus Kas Bersih" value={overview.net_cash_flow} tone={overview.net_cash_flow < 0 ? 'negative' : undefined} />
                            {overview.adjustment !== 0 && <Stat label="Penyesuaian" value={overview.adjustment} />}
                        </div>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">Posisi Keuangan pada {formatShortDate(range.end)}</CardTitle>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-2">
                                <Row label="Total Uang" value={formatRupiah(p.liquid)} />
                                <Row label="Piutang" value={formatRupiah(p.receivables)} />
                                <Row label="Utang" value={`-${formatRupiah(p.payables)}`} />
                                <Row label="Posisi Bersih" value={formatRupiah(p.net_position)} strong />
                                <div className="my-1 border-t" />
                                <Row label="Dana Aman" value={formatRupiah(p.protected)} />
                                <Row label="Tersedia" value={formatRupiah(p.available)} strong />
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center justify-between text-base">
                                    <span>Rekonsiliasi Saldo</span>
                                    {reconciliation.reconciled ? (
                                        <span className="rounded bg-green-500/10 px-1.5 py-0.5 text-xs font-medium text-green-600">
                                            Cocok
                                        </span>
                                    ) : (
                                        <span className="rounded bg-red-500/10 px-1.5 py-0.5 text-xs font-medium text-red-600">
                                            Tidak cocok
                                        </span>
                                    )}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-2">
                                <Row label={`Saldo awal (${formatShortDate(range.start)})`} value={formatRupiah(reconciliation.opening)} strong />
                                {reconciliation.lines.map((line) => (
                                    <Row key={line.key} label={line.label} value={signed(line.amount)} />
                                ))}
                                {reconciliation.lines.length === 0 && (
                                    <p className="text-sm text-muted-foreground">Tidak ada pergerakan uang pada rentang ini.</p>
                                )}
                                <div className="my-1 border-t" />
                                <Row label={`Saldo akhir (${formatShortDate(range.end)})`} value={formatRupiah(reconciliation.closing)} strong />
                                {!reconciliation.reconciled && (
                                    <p className="text-xs text-red-600">
                                        Saldo awal ditambah pergerakan tidak sama dengan saldo akhir. Ini menandakan ada data yang perlu diperiksa.
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">Tren 6 Periode Terakhir</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <TrendChart points={trend} />
                            </CardContent>
                        </Card>
                    </TabsContent>

                    {/* KATEGORI */}
                    <TabsContent value="categories" className="flex flex-col gap-4 pt-4">
                        <div className="flex justify-end">
                            <ExportLink href={`/export/reports/categories?${query}`}>Ekspor CSV</ExportLink>
                        </div>
                        <CategoryBlock title="Pengeluaran per Kategori" data={categories.expense} kind="expense" />
                        <CategoryBlock title="Pemasukan per Kategori" data={categories.income} kind="income" />
                    </TabsContent>

                    {/* REKENING */}
                    <TabsContent value="accounts" className="flex flex-col gap-4 pt-4">
                        <div className="flex justify-end">
                            <ExportLink href={`/export/reports/accounts?${query}`}>Ekspor CSV</ExportLink>
                        </div>
                        <Card>
                            <CardContent className="overflow-x-auto pt-6">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="text-left text-xs text-muted-foreground">
                                            <th className="pb-2 font-medium">Rekening</th>
                                            <th className="pb-2 text-right font-medium">Saldo Awal</th>
                                            <th className="pb-2 text-right font-medium">Masuk</th>
                                            <th className="pb-2 text-right font-medium">Keluar</th>
                                            <th className="pb-2 text-right font-medium">Saldo Akhir</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {accounts.items.map((a) => (
                                            <tr key={a.id} className="border-t">
                                                <td className="py-2">
                                                    <Link href={`/accounts/${a.id}`} className="hover:underline">
                                                        {a.name}
                                                    </Link>
                                                    <span className="block text-xs text-muted-foreground">
                                                        {ACCOUNT_TYPE_LABELS[a.account_type]}
                                                    </span>
                                                </td>
                                                <td className="py-2 text-right tabular-nums">{formatRupiah(a.opening)}</td>
                                                <td className="py-2 text-right tabular-nums">{formatRupiah(a.inflow)}</td>
                                                <td className="py-2 text-right tabular-nums">{formatRupiah(a.outflow)}</td>
                                                <td className="py-2 text-right font-medium tabular-nums">{formatRupiah(a.closing)}</td>
                                            </tr>
                                        ))}
                                        <tr className="border-t font-semibold">
                                            <td className="py-2">Total</td>
                                            <td className="py-2 text-right tabular-nums">{formatRupiah(accounts.totals.opening)}</td>
                                            <td className="py-2 text-right tabular-nums">{formatRupiah(accounts.totals.inflow)}</td>
                                            <td className="py-2 text-right tabular-nums">{formatRupiah(accounts.totals.outflow)}</td>
                                            <td className="py-2 text-right tabular-nums">{formatRupiah(accounts.totals.closing)}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>
                        <p className="text-xs text-muted-foreground">
                            Arus masuk/keluar mencakup transfer antar rekening. Transaksi yang dibatalkan tidak dihitung.
                        </p>
                    </TabsContent>

                    {/* ANGGARAN & TABUNGAN */}
                    <TabsContent value="plans" className="flex flex-col gap-6 pt-4">
                        <section className="flex flex-col gap-3">
                            <h2 className="text-lg font-semibold">Anggaran</h2>
                            {!range.aligned && (
                                <p className="text-sm text-muted-foreground">
                                    Anggaran dihitung per periode keuangan. Pilih Periode Ini atau Periode Lalu untuk melihatnya.
                                </p>
                            )}
                            {range.aligned && !budget && (
                                <p className="text-sm text-muted-foreground">Belum ada anggaran pada periode ini.</p>
                            )}
                            {budget && (
                                <>
                                    <div className="grid grid-cols-3 gap-3">
                                        <Stat label="Anggaran" value={budget.totals.budget} />
                                        <Stat label="Terpakai" value={budget.totals.used} />
                                        <Stat label="Sisa" value={budget.totals.remaining} tone={budget.totals.remaining < 0 ? 'negative' : undefined} />
                                    </div>
                                    {budget.items.map((item) => (
                                        <BudgetItemRow key={item.category_id} item={item} />
                                    ))}
                                </>
                            )}
                        </section>

                        <section className="flex flex-col gap-3">
                            <h2 className="text-lg font-semibold">Tabungan</h2>
                            {savings.funds.length === 0 && <p className="text-sm text-muted-foreground">Belum ada dana tabungan.</p>}
                            {savings.funds.map((f) => (
                                <Card key={f.id}>
                                    <CardContent className="flex flex-col gap-2 py-4">
                                        <div className="flex items-center justify-between gap-3">
                                            <Link href={`/savings/${f.id}`} className="font-medium hover:underline">
                                                {f.name}
                                            </Link>
                                            <span className="font-semibold tabular-nums">{formatRupiah(f.balance)}</span>
                                        </div>
                                        {f.target_amount > 0 && (
                                            <>
                                                <ProgressBar value={f.target_progress} label="Progres target" />
                                                <p className="text-xs text-muted-foreground">
                                                    {f.target_progress}% dari target {formatRupiah(f.target_amount)}
                                                </p>
                                            </>
                                        )}
                                        <div className="grid grid-cols-3 gap-2 text-xs">
                                            <span>
                                                <span className="block text-muted-foreground">Ditabung</span>
                                                {formatRupiah(f.contributed)}
                                            </span>
                                            <span>
                                                <span className="block text-muted-foreground">Dipakai</span>
                                                {formatRupiah(f.used)}
                                            </span>
                                            <span>
                                                <span className="block text-muted-foreground">Dilepas</span>
                                                {formatRupiah(f.released)}
                                            </span>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}
                        </section>
                    </TabsContent>

                    {/* PINJAMAN */}
                    <TabsContent value="loans" className="flex flex-col gap-4 pt-4">
                        <div className="grid grid-cols-2 gap-3">
                            <Stat label="Piutang (saat ini)" value={loans.receivables} />
                            <Stat label="Utang (saat ini)" value={loans.payables} />
                        </div>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">Aktivitas pada Rentang Ini</CardTitle>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-2">
                                <Row label="Pinjaman diberikan" value={formatRupiah(loans.activity.given)} />
                                <Row label="Pembayaran piutang diterima" value={formatRupiah(loans.activity.received)} />
                                <Row label="Pinjaman diterima" value={formatRupiah(loans.activity.borrowed)} />
                                <Row label="Pembayaran utang" value={formatRupiah(loans.activity.paid)} />
                                {loans.overdue_count > 0 && (
                                    <p className="pt-1 text-xs text-red-600">{loans.overdue_count} pinjaman sudah jatuh tempo.</p>
                                )}
                            </CardContent>
                        </Card>

                        {loans.loans.map((loan) => (
                            <Link key={loan.id} href={`/loans/${loan.id}`}>
                                <Card className="transition-colors hover:bg-muted/40">
                                    <CardContent className="flex items-center justify-between gap-3 py-3">
                                        <div>
                                            <p className="font-medium">{loan.contact_name}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {loan.direction === 'lending' ? 'Piutang' : 'Utang'}
                                            </p>
                                        </div>
                                        <div className="flex flex-col items-end gap-1">
                                            <span className="font-semibold tabular-nums">{formatRupiah(loan.outstanding)}</span>
                                            <LoanStatusBadge status={loan.status} />
                                        </div>
                                    </CardContent>
                                </Card>
                            </Link>
                        ))}
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

ReportsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Laporan',
            href: '/reports',
        },
    ],
};
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatLongDate, formatRupiah } from '@/lib/format';
import {
    TRANSACTION_TYPE_LABELS,
    type JournalLineItem,
    type ProtectedUsageItem,
    type TransactionDetail,
} from '@/types/finance';

interface Props {
    transaction: TransactionDetail;
    journal: JournalLineItem[];
    protected_usage: ProtectedUsageItem[];
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-start justify-between gap-3 text-sm">
            <span className="text-muted-foreground">{label}</span>
            <span className="text-right">{value}</span>
        </div>
    );
}

function Related({ label, id }: { label: string; id: string }) {
    return (
        <div className="flex items-center justify-between gap-3 text-sm">
            <span className="text-muted-foreground">{label}</span>
            <Link href={`/transactions/${id}`} className="text-primary underline-offset-2 hover:underline">
                Lihat transaksi
            </Link>
        </div>
    );
}

function statusLabel(t: TransactionDetail): string {
    if (t.is_reversal) return 'Pembatalan';
    if (t.status === 'reversed') return t.replaced_by_id ? 'Diganti' : 'Dibatalkan';
    return 'Aktif';
}

function CancelPanel({ transaction }: { transaction: TransactionDetail }) {
    const [confirming, setConfirming] = useState(false);
    const { data, setData, post, processing, errors } = useForm({ reason: '' });
    const formError = (errors as Record<string, string>).form;

    function submit(e: FormEvent) {
        e.preventDefault();
        post(`/transactions/${transaction.id}/cancel`, {
            preserveScroll: true,
            onSuccess: () => setConfirming(false),
        });
    }

    if (!confirming) {
        return (
            <>
                {formError && <p className="text-sm text-destructive">{formError}</p>}
                <Button variant="outline" onClick={() => setConfirming(true)}>
                    Batalkan
                </Button>
            </>
        );
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-3 rounded-md border border-destructive/50 p-3">
            <p className="text-sm">
                Transaksi ini akan dibatalkan. Saldo, anggaran, dan laporan periodenya dikoreksi, dan riwayatnya tetap
                tercatat.
            </p>

            {formError && <p className="text-sm text-destructive">{formError}</p>}

            <div className="grid gap-2">
                <Label htmlFor="cancel-reason">Alasan (opsional)</Label>
                <Input
                    id="cancel-reason"
                    value={data.reason}
                    onChange={(e) => setData('reason', e.target.value)}
                    maxLength={255}
                />
                {errors.reason && <p className="text-sm text-destructive">{errors.reason}</p>}
            </div>

            <div className="flex gap-2">
                <Button type="submit" variant="destructive" disabled={processing}>
                    Ya, batalkan
                </Button>
                <Button type="button" variant="outline" onClick={() => setConfirming(false)}>
                    Kembali
                </Button>
            </div>
        </form>
    );
}

export default function TransactionShow({ transaction: t, journal, protected_usage }: Props) {
    const accountText =
        t.type === 'transfer'
            ? `${t.from_account} → ${t.to_account}`
            : (t.to_account ?? t.from_account ?? '-');

    return (
        <>
            <Head title="Detail Transaksi" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <Card>
                    <CardHeader>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                {TRANSACTION_TYPE_LABELS[t.type]}
                            </CardTitle>
                            <span className="rounded bg-muted px-1.5 py-0.5 text-xs font-medium">{statusLabel(t)}</span>
                        </div>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <p className="text-3xl font-semibold tabular-nums">{formatRupiah(t.amount)}</p>

                        <div className="flex flex-col gap-2">
                            <Detail label="Tanggal" value={formatLongDate(t.transaction_date)} />
                            <Detail label="Rekening" value={accountText} />
                            {t.category && <Detail label="Kategori" value={t.category} />}
                            {t.counterparty_name && <Detail label="Pihak terkait" value={t.counterparty_name} />}
                            {t.description && <Detail label="Catatan" value={t.description} />}
                            {t.period && (
                                <Detail
                                    label="Periode"
                                    value={`${formatLongDate(t.period.start)} – ${formatLongDate(t.period.end)}`}
                                />
                            )}
                            {t.posted_at && (
                                <Detail label="Dicatat" value={new Date(t.posted_at).toLocaleString('id-ID')} />
                            )}
                            {t.loan_id && (
                                <div className="flex items-center justify-between gap-3 text-sm">
                                    <span className="text-muted-foreground">Pinjaman</span>
                                    <Link href={`/loans/${t.loan_id}`} className="text-primary hover:underline">
                                        Lihat pinjaman
                                    </Link>
                                </div>
                            )}
                            {t.reversal_of_id && <Related label="Membatalkan" id={t.reversal_of_id} />}
                            {t.reversed_by_id && <Related label="Dibatalkan oleh" id={t.reversed_by_id} />}
                            {t.replaced_by_id && <Related label="Digantikan oleh" id={t.replaced_by_id} />}
                            {t.replaces_id && <Related label="Hasil perubahan dari" id={t.replaces_id} />}
                        </div>

                        {(t.can_edit || t.can_cancel) && (
                            <div className="flex flex-col gap-3">
                                <div className="flex flex-wrap gap-2">
                                    {t.can_edit && (
                                        <Button asChild>
                                            <Link href={`/transactions/${t.id}/edit`}>Edit</Link>
                                        </Button>
                                    )}
                                </div>
                                {t.can_cancel && <CancelPanel transaction={t} />}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {protected_usage.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Dana Aman</CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-2 text-sm">
                            {protected_usage.map((u, i) => (
                                <div key={i} className="flex items-center justify-between gap-3">
                                    <span>
                                        {u.fund} · {u.account}
                                    </span>
                                    <span className="tabular-nums">
                                        {u.entry_type === 'allocation' ? '+' : '-'}
                                        {formatRupiah(u.amount)}
                                    </span>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Jurnal</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="text-left text-xs text-muted-foreground">
                                    <th className="pb-2 font-medium">Akun</th>
                                    <th className="pb-2 text-right font-medium">Debit</th>
                                    <th className="pb-2 text-right font-medium">Kredit</th>
                                </tr>
                            </thead>
                            <tbody>
                                {journal.map((line, i) => (
                                    <tr key={i} className="border-t">
                                        <td className="py-2">{line.ledger_account}</td>
                                        <td className="py-2 text-right tabular-nums">
                                            {line.debit > 0 ? formatRupiah(line.debit) : ''}
                                        </td>
                                        <td className="py-2 text-right tabular-nums">
                                            {line.credit > 0 ? formatRupiah(line.credit) : ''}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

TransactionShow.layout = {
    breadcrumbs: [
        {
            title: 'Transaksi',
            href: '/transactions',
        },
        {
            title: 'Detail',
            href: '/transactions',
        },
    ],
};
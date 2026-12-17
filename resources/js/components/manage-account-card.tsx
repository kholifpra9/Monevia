import { router, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ACCOUNT_TYPE_LABELS, type AccountDetail, type AccountType } from '@/types/finance';

export function ManageAccountCard({ account, hasTransactions }: { account: AccountDetail; hasTransactions: boolean }) {
    const { errors: pageErrors } = usePage<{ errors: Record<string, string> }>().props;
    const { data, setData, put, processing, errors } = useForm({
        name: account.name,
        account_type: account.account_type,
        provider_name: account.provider_name ?? '',
        notes: account.notes ?? '',
    });

    const base = `/accounts/${account.id}`;
    const archived = account.status === 'archived';

    function save(e: FormEvent) {
        e.preventDefault();
        put(base, { preserveScroll: true });
    }

    function remove() {
        if (confirm('Hapus rekening ini secara permanen?')) router.delete(base);
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Kelola Rekening</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {pageErrors.form && <p className="text-sm text-destructive">{pageErrors.form}</p>}

                <form onSubmit={save} className="flex flex-col gap-3">
                    <div className="grid gap-1">
                        <Label htmlFor="acc-name">Nama</Label>
                        <Input id="acc-name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                        {errors.name && <p className="text-sm text-destructive">{errors.name}</p>}
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="acc-type">Jenis</Label>
                        <Select value={data.account_type} onValueChange={(v) => setData('account_type', v as AccountType)}>
                            <SelectTrigger id="acc-type">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {Object.entries(ACCOUNT_TYPE_LABELS).map(([value, label]) => (
                                    <SelectItem key={value} value={value}>
                                        {label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="acc-provider">Penyedia</Label>
                        <Input id="acc-provider" value={data.provider_name} onChange={(e) => setData('provider_name', e.target.value)} />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="acc-notes">Catatan</Label>
                        <Input id="acc-notes" value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </div>

                    <Button type="submit" disabled={processing}>
                        Simpan Perubahan
                    </Button>
                </form>

                <div className="flex flex-wrap gap-2 border-t pt-4">
                    {!archived && !account.is_primary && (
                        <Button variant="outline" onClick={() => router.post(`${base}/primary`, {}, { preserveScroll: true })}>
                            Jadikan Utama
                        </Button>
                    )}
                    {archived ? (
                        <Button variant="outline" onClick={() => router.post(`${base}/restore`, {}, { preserveScroll: true })}>
                            Pulihkan
                        </Button>
                    ) : (
                        <Button variant="outline" onClick={() => router.post(`${base}/archive`, {}, { preserveScroll: true })}>
                            Arsipkan
                        </Button>
                    )}
                    {!hasTransactions && (
                        <Button variant="destructive" onClick={remove}>
                            Hapus
                        </Button>
                    )}
                </div>

                {!archived && (
                    <p className="text-xs text-muted-foreground">
                        Arsip hanya bisa bila bukan rekening utama dan saldonya nol. Hapus hanya bila belum ada transaksi.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
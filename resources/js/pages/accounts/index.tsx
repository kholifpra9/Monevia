import { Head, useForm } from '@inertiajs/react';
import { Wallet } from 'lucide-react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { ACCOUNT_TYPE_LABELS, type AccountSummary, type AccountType } from '@/types/finance';

interface Props {
    accounts: AccountSummary[];
    total_balance: number;
}

export default function AccountsIndex({ accounts, total_balance }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        account_type: '' as AccountType | '',
        provider_name: '',
        initial_balance: '',
        is_primary: false,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/accounts', {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    }

    const previewBalance = data.initial_balance ? Number(data.initial_balance) : null;

    return (
        <AppLayout breadcrumbs={[{ title: 'Rekening', href: '/accounts' }]}>
            <Head title="Rekening" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm font-medium text-muted-foreground">Total Uang</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-3xl font-semibold">{formatRupiah(total_balance)}</p>
                    </CardContent>
                </Card>

                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">Daftar Rekening</h2>

                    {accounts.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Belum ada rekening. Tambahkan rekening pertama Anda di bawah.
                        </p>
                    )}

                    {accounts.map((account) => (
                        <Card key={account.id}>
                            <CardContent className="flex items-center justify-between gap-4 py-4">
                                <div className="flex items-center gap-3">
                                    <Wallet className="size-5 text-muted-foreground" />
                                    <div>
                                        <p className="font-medium">
                                            {account.name}
                                            {account.is_primary && (
                                                <span className="ml-2 rounded bg-primary/10 px-1.5 py-0.5 text-xs text-primary">
                                                    Utama
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {ACCOUNT_TYPE_LABELS[account.account_type]}
                                            {account.provider_name ? ` · ${account.provider_name}` : ''}
                                        </p>
                                    </div>
                                </div>
                                <p className="font-semibold tabular-nums">{formatRupiah(account.balance)}</p>
                            </CardContent>
                        </Card>
                    ))}
                </section>

                <Card>
                    <CardHeader>
                        <CardTitle>Tambah Rekening</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="flex flex-col gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nama Rekening</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    placeholder="Contoh: BCA"
                                />
                                {errors.name && <p className="text-sm text-destructive">{errors.name}</p>}
                            </div>

                            <div className="grid gap-2">
                                <Label>Jenis</Label>
                                <Select
                                    value={data.account_type}
                                    onValueChange={(value) => setData('account_type', value as AccountType)}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih jenis rekening" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {Object.entries(ACCOUNT_TYPE_LABELS).map(([value, label]) => (
                                            <SelectItem key={value} value={value}>
                                                {label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.account_type && (
                                    <p className="text-sm text-destructive">{errors.account_type}</p>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="provider_name">Penyedia (opsional)</Label>
                                <Input
                                    id="provider_name"
                                    value={data.provider_name}
                                    onChange={(e) => setData('provider_name', e.target.value)}
                                    placeholder="Contoh: Bank Central Asia"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="initial_balance">Saldo Awal</Label>
                                <Input
                                    id="initial_balance"
                                    inputMode="numeric"
                                    value={data.initial_balance}
                                    // hanya digit; backend tetap memvalidasi
                                    onChange={(e) => setData('initial_balance', e.target.value.replace(/\D/g, ''))}
                                    placeholder="0"
                                />
                                {previewBalance !== null && (
                                    <p className="text-xs text-muted-foreground">{formatRupiah(previewBalance)}</p>
                                )}
                                {errors.initial_balance && (
                                    <p className="text-sm text-destructive">{errors.initial_balance}</p>
                                )}
                            </div>

                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="is_primary"
                                    checked={data.is_primary}
                                    onCheckedChange={(checked) => setData('is_primary', checked === true)}
                                />
                                <Label htmlFor="is_primary">Jadikan rekening utama</Label>
                            </div>

                            <Button type="submit" disabled={processing}>
                                Simpan Rekening
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
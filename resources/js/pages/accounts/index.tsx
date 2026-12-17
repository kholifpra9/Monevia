import { Head, Link, router, useForm } from '@inertiajs/react';
import { Wallet, Plus, Landmark } from 'lucide-react';
import { type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

import { formatRupiah } from '@/lib/format';
import { ACCOUNT_TYPE_LABELS, type AccountSummary, type AccountType } from '@/types/finance';

interface Props {
    accounts: AccountSummary[];
    archived: AccountSummary[];
    total_balance: number;
}

export default function AccountsIndex({ accounts, archived, total_balance }: Props) {
    function move(index: number, delta: -1 | 1) {
        const ids = accounts.map((a) => a.id);
        const target = index + delta;

        if (target < 0 || target >= ids.length) return;

        [ids[index], ids[target]] = [ids[target], ids[index]];
        router.put('/accounts/order', { ids }, { preserveScroll: true });
    }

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

    const previewBalance = data.initial_balance
        ? Number(data.initial_balance)
        : null;

    return (
        <>
            <Head title="Rekening" />

            <div className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">

                {/* Page Header */}
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Rekening
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Kelola rekening dan pantau seluruh saldo keuanganmu.
                        </p>
                    </div>
                </div>

                {/* Total Balance */}
                <Card>
                    <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div className="flex items-center gap-4">
                            <div className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary/10">
                                <Wallet className="size-6 text-primary" />
                            </div>

                            <div>
                                <p className="text-sm font-medium text-muted-foreground">
                                    Total Uang
                                </p>
                                <p className="mt-1 text-2xl font-bold tracking-tight tabular-nums sm:text-3xl">
                                    {formatRupiah(total_balance)}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Gabungan seluruh saldo rekening
                                </p>
                            </div>
                        </div>

                        <div className="rounded-lg bg-muted/50 px-4 py-3 sm:text-right">
                            <p className="text-xs text-muted-foreground">
                                Total Rekening
                            </p>
                            <p className="text-xl font-semibold tabular-nums">
                                {accounts.length}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                {/* Main Content */}
                <div className="grid items-start gap-6 lg:grid-cols-[1.2fr_0.8fr]">

                    {/* Account List */}
                    <section className="min-w-0 space-y-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Daftar Rekening
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Semua rekening yang kamu miliki.
                                </p>
                            </div>
                        </div>

                        {accounts.length > 0 ? (
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                                {accounts.map((account, index) => (
                                    <div key={account.id} className="flex items-center gap-2">
                                        <Link href={`/accounts/${account.id}`} className="min-w-0 flex-1">
                                            <Card className="transition-colors hover:bg-muted/40">
                                                <CardContent className="p-4 sm:p-5">
                                                    <div className="flex items-start justify-between gap-3">
                                                        <div className="flex min-w-0 items-center gap-3">
                                                            <div
                                                                className={`flex size-11 shrink-0 items-center justify-center rounded-xl ${
                                                                    account.is_primary
                                                                        ? 'bg-primary/10 text-primary'
                                                                        : 'bg-muted text-muted-foreground'
                                                                }`}
                                                            >
                                                                <Landmark className="size-5" />
                                                            </div>

                                                            <div className="min-w-0">
                                                                <div className="flex flex-wrap items-center gap-2">
                                                                    <p className="truncate font-semibold">
                                                                        {account.name}
                                                                    </p>

                                                                    {account.is_primary && (
                                                                        <span className="rounded-md bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary">
                                                                            Utama
                                                                        </span>
                                                                    )}
                                                                </div>

                                                                <p className="mt-1 text-xs text-muted-foreground">
                                                                    {ACCOUNT_TYPE_LABELS[account.account_type]}
                                                                </p>

                                                                {account.provider_name && (
                                                                    <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                                                        {account.provider_name}
                                                                    </p>
                                                                )}
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div className="mt-5 border-t pt-3">
                                                        <p className="text-xs text-muted-foreground">
                                                            Saldo tersedia
                                                        </p>
                                                        <p className="mt-1 text-lg font-bold tabular-nums">
                                                            {formatRupiah(account.balance)}
                                                        </p>
                                                    </div>
                                                </CardContent>
                                            </Card>
                                        </Link>
                                        <div className="flex flex-col">
                                            <Button size="icon" variant="ghost" aria-label={`Naikkan ${account.name}`} disabled={index === 0} onClick={() => move(index, -1)}>↑</Button>
                                            <Button size="icon" variant="ghost" aria-label={`Turunkan ${account.name}`} disabled={index === accounts.length - 1} onClick={() => move(index, 1)}>↓</Button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <Card>
                                <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
                                    <div className="flex size-14 items-center justify-center rounded-full bg-muted">
                                        <Wallet className="size-7 text-muted-foreground" />
                                    </div>

                                    <div>
                                        <p className="font-medium">
                                            Belum ada rekening
                                        </p>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            Tambahkan rekening pertamamu untuk mulai
                                            mengelola keuangan.
                                        </p>
                                    </div>
                                </CardContent>
                            </Card>
                        )}
                    </section>

                    {archived.length > 0 && (
                        <div className="space-y-2">
                            <h2 className="text-lg font-semibold">Arsip</h2>
                            {archived.map((a) => (
                                <Link key={a.id} href={`/accounts/${a.id}`} className="block rounded-lg border p-3 text-sm">
                                    {a.name}
                                </Link>
                            ))}
                        </div>
                    )}

                    {/* Create Account Form */}
                    <section className="min-w-0">
                        <Card>
                            <CardHeader>
                                <div className="flex items-center gap-3">
                                    <div className="flex size-10 items-center justify-center rounded-lg bg-primary/10">
                                        <Plus className="size-5 text-primary" />
                                    </div>

                                    <div>
                                        <CardTitle className="text-base">
                                            Tambah Rekening
                                        </CardTitle>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Masukkan informasi rekening baru.
                                        </p>
                                    </div>
                                </div>
                            </CardHeader>

                            <CardContent>
                                <form onSubmit={submit} className="space-y-5">

                                    {/* Account Name */}
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            Nama Rekening
                                        </Label>

                                        <Input
                                            id="name"
                                            value={data.name}
                                            onChange={(e) =>
                                                setData('name', e.target.value)
                                            }
                                            placeholder="Contoh: BCA Utama"
                                        />

                                        {errors.name && (
                                            <p className="text-sm text-destructive">
                                                {errors.name}
                                            </p>
                                        )}
                                    </div>

                                    {/* Account Type */}
                                    <div className="grid gap-2">
                                        <Label htmlFor="account_type">
                                            Jenis Rekening
                                        </Label>

                                        <Select
                                            value={data.account_type}
                                            onValueChange={(value) =>
                                                setData('account_type', value as AccountType)
                                            }
                                        >
                                            <SelectTrigger id="account_type">
                                                <SelectValue placeholder="Pilih jenis rekening" />
                                            </SelectTrigger>

                                            <SelectContent>
                                                {Object.entries(ACCOUNT_TYPE_LABELS).map(
                                                    ([value, label]) => (
                                                        <SelectItem
                                                            key={value}
                                                            value={value}
                                                        >
                                                            {label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>

                                        {errors.account_type && (
                                            <p className="text-sm text-destructive">
                                                {errors.account_type}
                                            </p>
                                        )}
                                    </div>

                                    {/* Provider */}
                                    <div className="grid gap-2">
                                        <Label htmlFor="provider_name">
                                            Penyedia
                                            <span className="ml-1 font-normal text-muted-foreground">
                                                (Opsional)
                                            </span>
                                        </Label>

                                        <Input
                                            id="provider_name"
                                            value={data.provider_name}
                                            onChange={(e) =>
                                                setData('provider_name', e.target.value)
                                            }
                                            placeholder="Contoh: Bank Central Asia"
                                        />

                                        {errors.provider_name && (
                                            <p className="text-sm text-destructive">
                                                {errors.provider_name}
                                            </p>
                                        )}
                                    </div>

                                    {/* Initial Balance */}
                                    <div className="grid gap-2">
                                        <Label htmlFor="initial_balance">
                                            Saldo Awal
                                        </Label>

                                        <Input
                                            id="initial_balance"
                                            inputMode="numeric"
                                            value={data.initial_balance}
                                            onChange={(e) =>
                                                setData(
                                                    'initial_balance',
                                                    e.target.value.replace(/\D/g, ''),
                                                )
                                            }
                                            placeholder="0"
                                        />

                                        {previewBalance !== null && (
                                            <p className="text-xs font-medium text-primary">
                                                {formatRupiah(previewBalance)}
                                            </p>
                                        )}

                                        {errors.initial_balance && (
                                            <p className="text-sm text-destructive">
                                                {errors.initial_balance}
                                            </p>
                                        )}
                                    </div>

                                    {/* Primary Account */}
                                    <div className="flex items-start gap-3 rounded-lg border p-3">
                                        <Checkbox
                                            id="is_primary"
                                            checked={data.is_primary}
                                            onCheckedChange={(checked) =>
                                                setData('is_primary', checked === true)
                                            }
                                        />

                                        <div className="grid gap-1">
                                            <Label
                                                htmlFor="is_primary"
                                                className="cursor-pointer font-medium"
                                            >
                                                Jadikan rekening utama
                                            </Label>

                                            <p className="text-xs text-muted-foreground">
                                                Gunakan rekening ini sebagai rekening
                                                utama kamu.
                                            </p>
                                        </div>
                                    </div>

                                    {/* Submit */}
                                    <Button
                                        type="submit"
                                        className="w-full"
                                        disabled={processing}
                                    >
                                        {processing
                                            ? 'Menyimpan...'
                                            : 'Simpan Rekening'}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    </section>
                </div>
            </div>
        </>
    );
}

AccountsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Rekening',
            href: '/accounts',
        },
    ],
};

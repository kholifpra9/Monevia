import { useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatRupiah } from '@/lib/format';

export function AddBudgetCategoryForm() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        amount: '',
        apply_to: 'current' as 'current' | 'next',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/budgets/categories', {
            preserveScroll: true,
            onSuccess: () => reset('name', 'amount'),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Tambah Anggaran Baru</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <p className="text-sm text-muted-foreground">
                        Buat kategori sendiri, misalnya Jajan Anak. Kategori ini juga langsung bisa dipakai saat
                        mencatat pengeluaran.
                    </p>

                    <div className="grid gap-2">
                        <Label htmlFor="new-category-name">Nama</Label>
                        <Input
                            id="new-category-name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="Contoh: Jajan Anak"
                            maxLength={50}
                        />
                        {errors.name && <p className="text-sm text-destructive">{errors.name}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="new-category-amount">Anggaran (opsional)</Label>
                        <Input
                            id="new-category-amount"
                            inputMode="numeric"
                            value={data.amount}
                            onChange={(e) => setData('amount', e.target.value.replace(/\D/g, ''))}
                            placeholder="0"
                        />
                        {data.amount && (
                            <p className="text-xs text-muted-foreground">{formatRupiah(Number(data.amount))}</p>
                        )}
                        {errors.amount && <p className="text-sm text-destructive">{errors.amount}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label>Berlaku untuk</Label>
                        <Select
                            value={data.apply_to}
                            onValueChange={(v) => setData('apply_to', v as 'current' | 'next')}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="current">Periode ini dan seterusnya</SelectItem>
                                <SelectItem value="next">Mulai periode berikutnya</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <Button type="submit" disabled={processing}>
                        Tambah
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}
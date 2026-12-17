import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface CategoryItem {
    id: string;
    name: string;
    icon: string | null;
    is_active: boolean;
}

type Kind = 'expense' | 'income';

function Row({ item, index, total, onMove }: { item: CategoryItem; index: number; total: number; onMove: (delta: -1 | 1) => void }) {
    const [editing, setEditing] = useState(false);
    const { data, setData, put, processing, errors } = useForm({ name: item.name, icon: item.icon ?? '' });

    function save(e: FormEvent) {
        e.preventDefault();
        put(`/categories/${item.id}`, { preserveScroll: true, onSuccess: () => setEditing(false) });
    }

    return (
        <li className="flex flex-col gap-2 border-b py-2">
            <div className="flex items-center gap-2">
                <span className={`flex-1 ${item.is_active ? '' : 'text-muted-foreground line-through'}`}>
                    {item.icon} {item.name}
                </span>
                <Button size="icon" variant="ghost" aria-label={`Naikkan ${item.name}`} disabled={index === 0} onClick={() => onMove(-1)}>↑</Button>
                <Button size="icon" variant="ghost" aria-label={`Turunkan ${item.name}`} disabled={index === total - 1} onClick={() => onMove(1)}>↓</Button>
                <Button size="sm" variant="outline" onClick={() => setEditing(!editing)}>Ubah</Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => router.post(`/categories/${item.id}/${item.is_active ? 'deactivate' : 'activate'}`, {}, { preserveScroll: true })}
                >
                    {item.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                </Button>
            </div>

            {editing && (
                <form onSubmit={save} className="flex flex-wrap items-end gap-2">
                    <div className="grid gap-1">
                        <Label htmlFor={`name-${item.id}`}>Nama</Label>
                        <Input id={`name-${item.id}`} value={data.name} onChange={(e) => setData('name', e.target.value)} maxLength={50} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor={`icon-${item.id}`}>Ikon (emoji)</Label>
                        <Input id={`icon-${item.id}`} className="w-24" value={data.icon} onChange={(e) => setData('icon', e.target.value)} maxLength={8} />
                    </div>
                    <Button type="submit" disabled={processing}>Simpan</Button>
                    {errors.name && <p className="w-full text-sm text-destructive">{errors.name}</p>}
                </form>
            )}
        </li>
    );
}

function Section({ title, kind, items }: { title: string; kind: Kind; items: CategoryItem[] }) {
    const add = useForm({ type: kind, name: '' });

    function move(index: number, delta: -1 | 1) {
        const ids = items.map((i) => i.id);
        const target = index + delta;

        if (target < 0 || target >= ids.length) return;

        [ids[index], ids[target]] = [ids[target], ids[index]];
        router.put('/categories/order', { type: kind, ids }, { preserveScroll: true });
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        add.post('/categories', { preserveScroll: true, onSuccess: () => add.reset('name') });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{title}</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                <ul>
                    {items.map((item, index) => (
                        <Row key={item.id} item={item} index={index} total={items.length} onMove={(d) => move(index, d)} />
                    ))}
                </ul>

                <form onSubmit={submit} className="flex items-end gap-2">
                    <div className="grid flex-1 gap-1">
                        <Label htmlFor={`new-${kind}`}>Kategori baru</Label>
                        <Input id={`new-${kind}`} value={add.data.name} onChange={(e) => add.setData('name', e.target.value)} maxLength={50} />
                    </div>
                    <Button type="submit" disabled={add.processing || add.data.name.trim() === ''}>Tambah</Button>
                </form>
                {add.errors.name && <p className="text-sm text-destructive">{add.errors.name}</p>}
            </CardContent>
        </Card>
    );
}

export default function CategoriesIndex({ categories }: { categories: Record<Kind, CategoryItem[]> }) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    return (
        <>
            <Head title="Kelola Kategori" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                {errors.form && <p className="text-sm text-destructive">{errors.form}</p>}
                <p className="text-sm text-muted-foreground">
                    Kategori yang sudah dipakai transaksi tidak dihapus, hanya dinonaktifkan. Menonaktifkan kategori juga melepasnya dari rencana anggaran; periode yang sudah berjalan tidak berubah.
                </p>
                <Section title="Pengeluaran" kind="expense" items={categories.expense} />
                <Section title="Pemasukan" kind="income" items={categories.income} />
            </div>
        </>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [{ title: 'Kelola Kategori', href: '/categories' }],
};
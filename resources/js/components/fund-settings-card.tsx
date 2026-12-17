import { router, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SavingsFundSummary } from '@/types/finance';

export function FundSettingsCard({ fund, status }: { fund: SavingsFundSummary; status: 'active' | 'archived' }) {
    const { errors: pageErrors } = usePage<{ errors: Record<string, string> }>().props;
    const { data, setData, put, processing, errors } = useForm({
        name: fund.name,
        target_amount: fund.target_amount ? String(fund.target_amount) : '',
        monthly_contribution_target: fund.monthly_target ? String(fund.monthly_target) : '',
        notes: fund.notes ?? '',
    });

    const digits = (v: string) => v.replace(/\D/g, '');

    function save(e: FormEvent) {
        e.preventDefault();
        put(`/savings/${fund.id}`, { preserveScroll: true });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Pengaturan Dana</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {pageErrors.form && <p className="text-sm text-destructive">{pageErrors.form}</p>}

                <form onSubmit={save} className="flex flex-col gap-3">
                    <div className="grid gap-1">
                        <Label htmlFor="fund-name-edit">Nama</Label>
                        <Input id="fund-name-edit" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                        {errors.name && <p className="text-sm text-destructive">{errors.name}</p>}
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="fund-target-edit">Target</Label>
                        <Input id="fund-target-edit" inputMode="numeric" value={data.target_amount} onChange={(e) => setData('target_amount', digits(e.target.value))} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="fund-monthly-edit">Target kontribusi per periode</Label>
                        <Input id="fund-monthly-edit" inputMode="numeric" value={data.monthly_contribution_target} onChange={(e) => setData('monthly_contribution_target', digits(e.target.value))} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="fund-notes-edit">Catatan</Label>
                        <Input id="fund-notes-edit" value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </div>
                    <Button type="submit" disabled={processing}>Simpan Perubahan</Button>
                </form>

                <div className="border-t pt-4">
                    {status === 'active' ? (
                        <>
                            <Button variant="outline" onClick={() => router.post(`/savings/${fund.id}/archive`, {}, { preserveScroll: true })}>
                                Arsipkan
                            </Button>
                            <p className="pt-2 text-xs text-muted-foreground">Dana hanya bisa diarsipkan bila saldonya nol.</p>
                        </>
                    ) : (
                        <Button variant="outline" onClick={() => router.post(`/savings/${fund.id}/restore`, {}, { preserveScroll: true })}>
                            Pulihkan
                        </Button>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
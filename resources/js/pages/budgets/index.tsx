import { Head } from '@inertiajs/react';

import { BudgetItemRow } from '@/components/budget-item-row';
import { PeriodSelector } from '@/components/period-selector';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatRupiah } from '@/lib/format';
import type { BudgetEditorCategory, BudgetProgress, SelectedPeriod } from '@/types/finance';
import { AddBudgetCategoryForm } from '@/components/add-budget-category-form';
import { BudgetEditor } from '@/components/budget-editor';

interface Props {
    selected_period: SelectedPeriod;
    progress: BudgetProgress;
    categories: BudgetEditorCategory[];
}

export default function BudgetsIndex({ selected_period, progress, categories }: Props) {
    

    return (
        <>
            <Head title="Anggaran" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <PeriodSelector selected={selected_period} path="/budgets" allowCustom={false} />

                {progress.has_budget ? (
                    <>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardTitle className="text-xs font-medium text-muted-foreground">
                                        Total Anggaran
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p className="text-lg font-semibold tabular-nums">
                                        {formatRupiah(progress.totals.budget)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardTitle className="text-xs font-medium text-muted-foreground">
                                        Terpakai
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p className="text-lg font-semibold tabular-nums">
                                        {formatRupiah(progress.totals.used)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardTitle className="text-xs font-medium text-muted-foreground">Sisa</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p
                                        className={`text-lg font-semibold tabular-nums ${
                                            progress.totals.remaining < 0 ? 'text-red-600' : ''
                                        }`}
                                    >
                                        {formatRupiah(progress.totals.remaining)}
                                    </p>
                                </CardContent>
                            </Card>
                        </div>

                        <section className="flex flex-col gap-3">
                            {progress.items.map((item) => (
                                <BudgetItemRow key={item.category_id} item={item} />
                            ))}
                        </section>
                    </>
                ) : (
                    <p className="text-sm text-muted-foreground">Belum ada anggaran untuk periode ini.</p>
                )}

                <AddBudgetCategoryForm />

                <BudgetEditor
                    key={categories.map((c) => c.id).join('-')}
                    categories={categories}
                />
            </div>
        </>
    );
}

BudgetsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Anggaran',
            href: '/budgets',
        },
    ],
};
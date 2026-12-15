<?php

namespace App\Domain\Finance\Reports\Services;

use App\Domain\Finance\Cycles\Data\PeriodRange;
use App\Domain\Finance\Reports\Services\Concerns\LedgerQueries;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class CashFlowService
{
    use LedgerQueries;

    /**
     * Ledger sistem (penyesuaian saldo) tidak dihitung sebagai pemasukan/pengeluaran,
     * melainkan dilaporkan terpisah sebagai 'adjustment' (selisih lebih dikurangi selisih kurang).
     *
     * @return array{income: int, expense: int, adjustment: int}
     */
    public function totals(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = $this->entries($user)
            ->whereBetween('t.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('la.account_class', ['income', 'expense'])
            ->groupBy('la.account_class', 'la.is_system')
            ->selectRaw('la.account_class AS class, la.is_system AS is_system, SUM(je.debit_amount) AS debit, SUM(je.credit_amount) AS credit')
            ->get();

        $income = 0;
        $expense = 0;
        $adjustment = 0;

        foreach ($rows as $row) {
            $debit = (int) $row->debit;
            $credit = (int) $row->credit;
            $isSystem = in_array($row->is_system, [true, 1, '1', 't', 'true'], true);

            if ($row->class === 'income') {
                $net = $credit - $debit;
                $isSystem ? $adjustment += $net : $income += $net;
            } else {
                $net = $debit - $credit;
                $isSystem ? $adjustment -= $net : $expense += $net;
            }
        }

        return ['income' => $income, 'expense' => $expense, 'adjustment' => $adjustment];
    }

    /**
     * @return array{
     *     income: array{total: int, items: list<array<string, mixed>>},
     *     expense: array{total: int, items: list<array<string, mixed>>},
     * }
     */
    public function byCategory(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = $this->entries($user)
            ->join('categories as c', 'c.ledger_account_id', '=', 'je.ledger_account_id')
            ->whereBetween('t.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('c.id', 'c.name', 'c.category_type')
            ->selectRaw('c.id AS category_id, c.name AS name, c.category_type AS type, SUM(je.debit_amount) AS debit, SUM(je.credit_amount) AS credit')
            ->get();

        $income = [];
        $expense = [];

        foreach ($rows as $row) {
            $isIncome = $row->type === 'income';
            $amount = $isIncome ? (int) $row->credit - (int) $row->debit : (int) $row->debit - (int) $row->credit;

            if ($amount <= 0) {
                continue; // kategori yang nol setelah pembatalan tidak ditampilkan
            }

            $item = ['category_id' => $row->category_id, 'name' => $row->name, 'amount' => $amount];

            $isIncome ? $income[] = $item : $expense[] = $item;
        }

        return ['income' => $this->withShare($income), 'expense' => $this->withShare($expense)];
    }

    /**
     * @param  list<PeriodRange>  $ranges
     * @return list<array{start: string, end: string, income: int, expense: int, net: int}>
     */
    public function trend(User $user, array $ranges): array
    {
        return array_map(function (PeriodRange $range) use ($user) {
            $totals = $this->totals($user, $range->start, $range->end);

            return [
                'start' => $range->start->toDateString(),
                'end' => $range->end->toDateString(),
                'income' => $totals['income'],
                'expense' => $totals['expense'],
                'net' => $totals['income'] - $totals['expense'],
            ];
        }, $ranges);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{total: int, items: list<array<string, mixed>>}
     */
    private function withShare(array $items): array
    {
        usort($items, fn ($a, $b) => $b['amount'] <=> $a['amount']);
        $total = array_sum(array_column($items, 'amount'));

        return [
            'total' => $total,
            // Persentase hanya untuk tampilan; nominal tetap integer
            'items' => array_map(fn ($i) => $i + ['share' => $total > 0 ? (int) round($i['amount'] / $total * 100) : 0], $items),
        ];
    }
}
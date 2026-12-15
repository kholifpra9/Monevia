<?php

namespace App\Domain\Finance\Reports\Services;

use App\Enums\SavingsFundStatus;
use App\Models\SavingsFund;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SavingsReportService
{
    /**
     * Per dana: saldo pada akhir rentang, kontribusi (alokasi biasa), dana yang dilepas tanpa dipakai,
     * dan dana yang dipakai untuk pengeluaran (sudah dinetkan dengan pembatalannya).
     *
     * @return array{funds: list<array<string, mixed>>, totals: array{balance: int, contributed: int, used: int, released: int}}
     */
    public function forRange(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $funds = SavingsFund::query()
            ->where('user_id', $user->id)
            ->where('status', SavingsFundStatus::Active->value)
            ->orderBy('name')
            ->get();

        $empty = ['funds' => [], 'totals' => ['balance' => 0, 'contributed' => 0, 'used' => 0, 'released' => 0]];

        if ($funds->isEmpty()) {
            return $empty;
        }

        $f = $from->toDateString();

        $rows = DB::table('savings_fund_entries as e')
            ->leftJoin('transactions as lt', 'lt.id', '=', 'e.linked_transaction_id')
            ->where('e.user_id', $user->id)
            ->where('e.transaction_date', '<=', $to->toDateString())
            ->groupBy('e.fund_id')
            ->selectRaw(<<<'SQL'
                e.fund_id AS fund_id,
                COALESCE(SUM(CASE WHEN e.entry_type = 'allocation' THEN e.amount ELSE -e.amount END), 0) AS balance,
                COALESCE(SUM(CASE WHEN e.transaction_date >= ? AND e.entry_type = 'allocation' AND e.linked_transaction_id IS NULL THEN e.amount ELSE 0 END), 0) AS contributed,
                COALESCE(SUM(CASE WHEN e.transaction_date >= ? AND e.entry_type = 'release' AND e.linked_transaction_id IS NULL THEN e.amount ELSE 0 END), 0) AS released,
                COALESCE(SUM(CASE WHEN e.transaction_date >= ? AND lt.transaction_type = 'expense' THEN (CASE WHEN e.entry_type = 'release' THEN e.amount ELSE -e.amount END) ELSE 0 END), 0) AS used
            SQL, [$f, $f, $f])
            ->get()
            ->keyBy('fund_id');

        $items = [];
        $totals = ['balance' => 0, 'contributed' => 0, 'used' => 0, 'released' => 0];

        foreach ($funds as $fund) {
            $row = $rows->get($fund->id);
            $balance = (int) ($row->balance ?? 0);
            $contributed = (int) ($row->contributed ?? 0);
            $used = (int) ($row->used ?? 0);
            $released = (int) ($row->released ?? 0);

            $items[] = [
                'id' => $fund->id,
                'name' => $fund->name,
                'target_amount' => $fund->target_amount,
                'monthly_target' => $fund->monthly_contribution_target,
                'balance' => $balance,
                'target_progress' => $fund->target_amount > 0 ? max(0, (int) round($balance / $fund->target_amount * 100)) : 0,
                'contributed' => $contributed,
                'used' => $used,
                'released' => $released,
            ];

            $totals['balance'] += $balance;
            $totals['contributed'] += $contributed;
            $totals['used'] += $used;
            $totals['released'] += $released;
        }

        return ['funds' => $items, 'totals' => $totals];
    }
}
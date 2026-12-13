<?php

namespace App\Domain\Finance\Savings\Services;

use App\Enums\SavingsFundStatus;
use App\Models\SavingsFund;
use App\Models\SavingsFundEntry;
use App\Models\User;
use Carbon\CarbonInterface;

class SavingsProgressService
{
    /**
     * @return list<array{
     *     id: string, name: string, notes: ?string, target_amount: int, balance: int, target_progress: int,
     *     monthly_target: int, contributed: int, contribution_remaining: int, contribution_progress: int
     * }>
     */
    public function forFunds(User $user, CarbonInterface $from, CarbonInterface $to, ?string $fundId = null): array
    {
        $funds = SavingsFund::query()
            ->where('user_id', $user->id)
            ->where('status', SavingsFundStatus::Active)
            ->when($fundId, fn ($q) => $q->whereKey($fundId))
            ->orderBy('name')
            ->get();

        if ($funds->isEmpty()) {
            return [];
        }

        $ids = $funds->pluck('id');

        $balances = SavingsFundEntry::query()
            ->where('user_id', $user->id)
            ->whereIn('fund_id', $ids)
            ->groupBy('fund_id')
            ->selectRaw("fund_id, COALESCE(SUM(CASE WHEN entry_type = 'allocation' THEN amount ELSE -amount END), 0) AS balance")
            ->get()
            ->pluck('balance', 'fund_id');

        // Kontribusi = alokasi biasa dalam periode. Alokasi yang tertaut transaksi
        // (pemindahan bersama transfer, atau pengembalian karena pembatalan) bukan tabungan baru.
        $contributions = SavingsFundEntry::query()
            ->where('user_id', $user->id)
            ->whereIn('fund_id', $ids)
            ->where('entry_type', 'allocation')
            ->whereNull('linked_transaction_id')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('fund_id')
            ->selectRaw('fund_id, SUM(amount) AS contributed')
            ->get()
            ->pluck('contributed', 'fund_id');

        return $funds->map(function (SavingsFund $f) use ($balances, $contributions) {
            $balance = (int) ($balances[$f->id] ?? 0);
            $contributed = (int) ($contributions[$f->id] ?? 0);

            return [
                'id' => $f->id,
                'name' => $f->name,
                'notes' => $f->notes,
                'target_amount' => $f->target_amount,
                'balance' => $balance,
                'target_progress' => $this->percent($balance, $f->target_amount),
                'monthly_target' => $f->monthly_contribution_target,
                'contributed' => $contributed,
                'contribution_remaining' => max(0, $f->monthly_contribution_target - $contributed),
                'contribution_progress' => $this->percent($contributed, $f->monthly_contribution_target),
            ];
        })->values()->all();
    }

    /** Hanya untuk tampilan. Nominal tetap integer. */
    private function percent(int $value, int $target): int
    {
        return $target > 0 ? max(0, (int) round($value / $target * 100)) : 0;
    }
}
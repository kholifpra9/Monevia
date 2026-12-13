<?php

namespace App\Domain\Finance\Savings\Services;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Models\Account;
use App\Models\SavingsFund;
use App\Models\SavingsFundEntry;
use App\Models\User;

class ProtectedFundService
{
    private const HELD_SQL = "COALESCE(SUM(CASE WHEN entry_type = 'allocation' THEN amount ELSE -amount END), 0)";

    public function __construct(
        private readonly CalculateAccountBalanceService $balances,
    ) {}

    /** @return array<string, int> account id => dana terlindungi */
    public function protectedByAccount(User $user): array
    {
        return SavingsFundEntry::query()
            ->where('user_id', $user->id)
            ->groupBy('account_id')
            ->selectRaw('account_id, '.self::HELD_SQL.' AS held')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->account_id => (int) $row->held])
            ->all();
    }

    public function protectedOnAccount(Account $account): int
    {
        $row = SavingsFundEntry::query()
            ->where('account_id', $account->id)
            ->selectRaw(self::HELD_SQL.' AS held')
            ->first();

        return (int) ($row->held ?? 0);
    }

    public function fundBalanceOnAccount(SavingsFund $fund, string $accountId): int
    {
        $row = SavingsFundEntry::query()
            ->where('fund_id', $fund->id)
            ->where('account_id', $accountId)
            ->selectRaw(self::HELD_SQL.' AS held')
            ->first();

        return (int) ($row->held ?? 0);
    }

    /** @return array<string, array<string, int>> fund id => [account id => dana terlindungi], hanya yang tidak nol */
    public function fundBalancesByAccount(User $user): array
    {
        $rows = SavingsFundEntry::query()
            ->where('user_id', $user->id)
            ->groupBy('fund_id', 'account_id')
            ->selectRaw('fund_id, account_id, '.self::HELD_SQL.' AS held')
            ->get();

        $result = [];

        foreach ($rows as $row) {
            if ((int) $row->held !== 0) {
                $result[$row->fund_id][$row->account_id] = (int) $row->held;
            }
        }

        return $result;
    }

    /** @return list<array{id: string, name: string, balance: int, protected: int, available: int}> */
    public function accountOverview(User $user): array
    {
        $accounts = $user->accounts()->active()->orderBy('display_order')->get();
        $balanceMap = $this->balances->forAccounts($accounts);
        $protectedMap = $this->protectedByAccount($user);

        return $accounts->map(function (Account $a) use ($balanceMap, $protectedMap) {
            $protected = $protectedMap[$a->id] ?? 0;

            return [
                'id' => $a->id,
                'name' => $a->name,
                'balance' => $balanceMap[$a->id],
                'protected' => $protected,
                'available' => $balanceMap[$a->id] - $protected,
            ];
        })->values()->all();
    }
}
<?php

namespace App\Domain\Finance\Ledger\Services;

use App\Enums\LedgerAccountClass;
use App\Models\LedgerAccount;
use App\Models\User;

class SystemLedgerAccountService
{
    public const OPENING_BALANCE_EQUITY = 'Opening Balance Equity';

    public const ADJUSTMENT_GAIN = 'Balance Adjustment Gain';
    public const ADJUSTMENT_LOSS = 'Balance Adjustment Loss';

    public function openingBalanceEquity(User $user): LedgerAccount
    {
        return $this->firstOrCreate($user, self::OPENING_BALANCE_EQUITY, LedgerAccountClass::Equity);
    }

    // Nanti ditambah: adjustmentIncome(), adjustmentExpense(), receivable(), payable()

    private function firstOrCreate(User $user, string $name, LedgerAccountClass $class): LedgerAccount
    {
        return LedgerAccount::firstOrCreate(
            ['user_id' => $user->id, 'name' => $name, 'is_system' => true],
            ['account_class' => $class, 'normal_balance' => $class->normalBalance()],
        );
    }

    public function adjustmentGain(User $user): LedgerAccount
    {
        return $this->firstOrCreate($user, self::ADJUSTMENT_GAIN, LedgerAccountClass::Income);
    }

    public function adjustmentLoss(User $user): LedgerAccount
    {
        return $this->firstOrCreate($user, self::ADJUSTMENT_LOSS, LedgerAccountClass::Expense);
    }
}
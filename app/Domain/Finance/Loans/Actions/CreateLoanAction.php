<?php

namespace App\Domain\Finance\Loans\Actions;

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Loans\Exceptions\InvalidLoanOperationException;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\LedgerAccountClass;
use App\Enums\LoanDirection;
use App\Enums\LoanStatus;
use App\Enums\TransactionType;
use App\Models\LedgerAccount;
use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CreateLoanAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly TransactionGuard $guard,
    ) {}

    public function execute(
        User $user,
        LoanDirection $direction,
        string $contactName,
        int $amount,
        string $accountId,
        CarbonInterface|string $loanDate,
        CarbonInterface|string|null $dueDate = null,
        ?string $notes = null,
    ): Loan {
        $contact = trim(preg_replace('/\s+/u', ' ', $contactName));

        if ($contact === '') {
            throw new InvalidLoanOperationException('Nama pihak terkait tidak boleh kosong.');
        }

        if ($amount <= 0) {
            throw new InvalidLoanOperationException('Nominal harus lebih besar dari nol.');
        }

        $loanDay = $this->day($loanDate);
        $dueDay = $dueDate !== null ? $this->day($dueDate) : null;

        if ($dueDay !== null && $dueDay->lessThan($loanDay)) {
            throw new InvalidLoanOperationException('Tanggal jatuh tempo tidak boleh sebelum tanggal pinjaman.');
        }

        return DB::transaction(function () use ($user, $direction, $contact, $amount, $accountId, $loanDay, $dueDay, $notes) {
            $lending = $direction === LoanDirection::Lending;

            // Memberi pinjaman mengeluarkan uang: kunci akun lalu cek saldo (menghormati Dana Aman)
            $account = $this->guard->account($user, $accountId, lock: $lending);

            if ($lending) {
                $this->guard->assertSufficientBalance($account, $amount);
            }

            $class = $lending ? LedgerAccountClass::Asset : LedgerAccountClass::Liability;

            $ledger = LedgerAccount::create([
                'user_id' => $user->id,
                'name' => ($lending ? 'Piutang - ' : 'Utang - ').$contact,
                'account_class' => $class,
                'normal_balance' => $class->normalBalance(),
                'related_entity_type' => 'loan',
            ]);

            $loan = Loan::create([
                'user_id' => $user->id,
                'ledger_account_id' => $ledger->id,
                'direction' => $direction,
                'contact_name' => $contact,
                'original_amount' => $amount,
                'loan_date' => $loanDay->toDateString(),
                'due_date' => $dueDay?->toDateString(),
                'status' => LoanStatus::Outstanding,
                'notes' => $notes,
            ]);

            $ledger->update(['related_entity_id' => $loan->id]);

            $this->postTransaction->execute($user, [
                'transaction_type' => $lending ? TransactionType::LoanDisbursement : TransactionType::Borrowing,
                'amount' => $amount,
                'loan_id' => $loan->id,
                'from_account_id' => $lending ? $account->id : null,
                'to_account_id' => $lending ? null : $account->id,
                'counterparty_name' => $contact,
                'transaction_date' => $loanDay->toDateString(),
                'description' => $notes ?? ($lending ? "Pinjaman kepada {$contact}" : "Pinjaman dari {$contact}"),
            ], $lending
                ? [
                    new JournalLine($ledger->id, debit: $amount),               // Piutang bertambah
                    new JournalLine($account->ledger_account_id, credit: $amount),
                ]
                : [
                    new JournalLine($account->ledger_account_id, debit: $amount),
                    new JournalLine($ledger->id, credit: $amount),              // Utang bertambah
                ]);

            return $loan->load('ledgerAccount');
        });
    }

    private function day(CarbonInterface|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date)->startOfDay();
    }
}
<?php

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Loans\Actions\CreateLoanAction;
use App\Domain\Finance\Reports\Services\CashFlowService;
use App\Domain\Finance\Reports\Services\PositionService;
use App\Domain\Finance\Savings\Actions\AllocateProtectedFundAction;
use App\Domain\Finance\Transactions\Actions\CancelTransactionAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\LoanDirection;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->s = seedReportScenario($this->user);
    $this->position = app(PositionService::class);
    $this->today = CarbonImmutable::today();

    $this->now = fn () => $this->position->asOf($this->user, $this->today);
});

it('keeps every journal balanced and every transaction journaled', function () {
    $unbalanced = DB::table('journal_entries')
        ->select('transaction_id')
        ->groupBy('transaction_id')
        ->havingRaw('SUM(debit_amount) <> SUM(credit_amount)')
        ->get();

    expect($unbalanced)->toHaveCount(0)
        ->and(Transaction::doesntHave('journalEntries')->count())->toBe(0)
        ->and((int) DB::table('journal_entries')->sum('debit_amount'))->toBe((int) DB::table('journal_entries')->sum('credit_amount'));
});

it('derives every account balance from the ledger', function () {
    $balances = app(CalculateAccountBalanceService::class);

    foreach (Account::where('user_id', $this->user->id)->get() as $account) {
        $raw = DB::table('journal_entries')
            ->where('ledger_account_id', $account->ledger_account_id)
            ->selectRaw('COALESCE(SUM(debit_amount - credit_amount), 0) AS total')
            ->value('total');

        expect($balances->forAccount($account))->toBe((int) $raw);
    }
});

it('does not change the total on an internal transfer', function () {
    $before = ($this->now)();

    app(TransferMoneyAction::class)->execute($this->user, [
        'from_account_id' => $this->s['bca']->id,
        'to_account_id' => $this->s['cash']->id,
        'amount' => 10_000,
    ]);

    expect(($this->now)())->toBe($before);
});

it('keeps receivables out of account balances', function () {
    $before = ($this->now)();

    app(CreateLoanAction::class)->execute($this->user, LoanDirection::Lending, 'Rudi', 10_000, $this->s['bca']->id, '2026-12-11');

    $after = ($this->now)();

    expect($after['liquid'])->toBe($before['liquid'] - 10_000)
        ->and($after['receivables'])->toBe($before['receivables'] + 10_000)
        ->and($after['net_position'])->toBe($before['net_position']);
});

it('does not treat borrowed money as income', function () {
    $incomeBefore = app(CashFlowService::class)->totals($this->user, CarbonImmutable::parse('2026-12-01'), $this->today)['income'];
    $before = ($this->now)();

    app(CreateLoanAction::class)->execute($this->user, LoanDirection::Borrowing, 'Tono', 50_000, $this->s['bca']->id, '2026-12-11');

    $after = ($this->now)();
    $incomeAfter = app(CashFlowService::class)->totals($this->user, CarbonImmutable::parse('2026-12-01'), $this->today)['income'];

    expect($incomeAfter)->toBe($incomeBefore)
        ->and($after['liquid'])->toBe($before['liquid'] + 50_000)
        ->and($after['payables'])->toBe($before['payables'] + 50_000)
        ->and($after['net_position'])->toBe($before['net_position']);
});

it('does not let protected funds add to the total assets', function () {
    $before = ($this->now)();

    app(AllocateProtectedFundAction::class)->execute($this->user, $this->s['fund'], $this->s['bca']->id, 100_000);

    $after = ($this->now)();

    expect($after['liquid'])->toBe($before['liquid'])
        ->and($after['protected'])->toBe($before['protected'] + 100_000)
        ->and($after['available'])->toBe($before['available'] - 100_000);
});

it('has no duplicate transactions: a transaction can be cancelled only once', function () {
    expect(fn () => app(CancelTransactionAction::class)->execute($this->user, $this->s['cancelled']->fresh()))
        ->toThrow(InvalidTransactionException::class);

    expect(Transaction::where('reversal_of_id', $this->s['cancelled']->id)->count())->toBe(1);
});

it('corrects journals and reports when a transaction is cancelled', function () {
    $totals = app(CashFlowService::class)->totals($this->user, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-31'));
    $categories = app(CashFlowService::class)->byCategory($this->user, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-31'));

    expect($totals['expense'])->toBe(50_000)   // bukan 75.000
        ->and(collect($categories['expense']['items'])->pluck('name')->all())->toBe(['Makan']);
});
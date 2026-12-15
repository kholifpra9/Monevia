<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Budgets\Services\BudgetAlertService;
use App\Domain\Finance\Ledger\Exceptions\InvalidJournalException;
use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Actions\CancelTransactionAction;
use App\Domain\Finance\Transactions\Actions\EditTransactionAction;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Transactions\Services\TransactionEligibilityService;
use App\Domain\Finance\Transactions\Services\TransactionFilterService;
use App\Enums\TransactionType;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\TransactionFilterRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\SavingsFundEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TransactionPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TransactionController extends Controller
{
    public function index(TransactionFilterRequest $request, TransactionFilterService $filterService): Response
    {
        $user = $request->user();
        $filters = $filterService->fromInput($user, $request->validated());

        $transactions = $filterService
            ->apply(
                Transaction::query()
                    ->where('user_id', $user->id)
                    ->with(['category:id,name', 'fromAccount:id,name', 'toAccount:id,name']),
                $filters,
            )
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Transaction $t) => TransactionPresenter::toArray($t));

        return Inertia::render('transactions/index', [
            'transactions' => $transactions,
            'filters' => $filters->toProps(),
            'resolved_range' => $filters->resolvedRange(),
            'options' => [
                'accounts' => $user->accounts()->orderBy('display_order')->get(['id', 'name']),
                'categories' => $user->categories()
                    ->orderBy('category_type')
                    ->orderBy('display_order')
                    ->get(['id', 'name', 'category_type'])
                    ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'type' => $c->category_type->value])
                    ->values(),
            ],
        ]);
    }

    public function create(Request $request, ProtectedFundService $protectedFunds): Response
    {
        return Inertia::render('transactions/create', $this->formProps($request->user(), $protectedFunds));
    }

    public function store(
        StoreTransactionRequest $request,
        RecordIncomeAction $income,
        RecordExpenseAction $expense,
        TransferMoneyAction $transfer,
        BudgetAlertService $budgetAlerts,
    ): RedirectResponse {
        $user = $request->user();
        $data = $request->validated();

        try {
            $transaction = match ($data['type']) {
                'income' => $income->execute($user, $data),
                'expense' => $expense->execute($user, $data),
                'transfer' => $transfer->execute($user, $data),
            };
        } catch (InvalidTransactionException|InvalidSavingsOperationException|InvalidJournalException $e) {
            $this->fail($e);
        }

        $redirect = to_route('transactions.index');

        if ($transaction->transaction_type === TransactionType::Expense) {
            $warning = $budgetAlerts->overbudgetMessage($user, $transaction);

            if ($warning) {
                $redirect->with('warning', $warning);
            }
        }

        return $redirect;
    }

    public function show(Request $request, string $transaction, TransactionEligibilityService $eligibility): Response
    {
        $t = $request->user()->transactions()
            ->with([
                'category:id,name',
                'fromAccount:id,name',
                'toAccount:id,name',
                'financialPeriod:id,start_date,end_date',
                'journalEntries.ledgerAccount:id,name',
            ])
            ->findOrFail($transaction);

        $reversedBy = Transaction::query()->where('reversal_of_id', $t->id)->value('id');
        $replacedBy = Transaction::query()->where('replaces_transaction_id', $t->id)->value('id');

        $protectedUsage = SavingsFundEntry::query()
            ->where('linked_transaction_id', $t->id)
            ->with(['fund:id,name', 'account:id,name'])
            ->get()
            ->map(fn (SavingsFundEntry $e) => [
                'fund' => $e->fund->name,
                'account' => $e->account->name,
                'entry_type' => $e->entry_type->value,
                'amount' => $e->amount,
            ])
            ->values();

        return Inertia::render('transactions/show', [
            'transaction' => TransactionPresenter::toArray($t) + [
                'loan_id' => $t->loan_id,
                'period' => $t->financialPeriod ? [
                    'start' => $t->financialPeriod->start_date->toDateString(),
                    'end' => $t->financialPeriod->end_date->toDateString(),
                ] : null,
                'posted_at' => $t->posted_at?->toIso8601String(),
                'reversal_of_id' => $t->reversal_of_id,
                'reversed_by_id' => $reversedBy,
                'replaces_id' => $t->replaces_transaction_id,
                'replaced_by_id' => $replacedBy,
                'can_edit' => $eligibility->canEdit($t),
                'can_cancel' => $eligibility->canCancel($t),
            ],
            'journal' => $t->journalEntries->map(fn ($e) => [
                'ledger_account' => $e->ledgerAccount->name,
                'debit' => $e->debit_amount,
                'credit' => $e->credit_amount,
            ])->values(),
            'protected_usage' => $protectedUsage,
        ]);
    }

    public function edit(
        Request $request,
        string $transaction,
        ProtectedFundService $protectedFunds,
        TransactionEligibilityService $eligibility,
    ): Response {
        $user = $request->user();
        $t = $user->transactions()->findOrFail($transaction);

        abort_unless($eligibility->canEdit($t), 404);

        $usage = SavingsFundEntry::query()
            ->where('linked_transaction_id', $t->id)
            ->where('entry_type', 'release')
            ->first();

        return Inertia::render('transactions/edit', $this->formProps($user, $protectedFunds) + [
            'transaction' => [
                'id' => $t->id,
                'type' => $t->transaction_type->value,
                'amount' => (string) $t->amount,
                'transaction_date' => $t->transaction_date->toDateString(),
                'from_account_id' => $t->from_account_id ?? '',
                'to_account_id' => $t->to_account_id ?? '',
                'category_id' => $t->category_id ?? '',
                'counterparty_name' => $t->counterparty_name ?? '',
                'description' => $t->description ?? '',
                'protected_fund_id' => $usage?->fund_id ?? '',
                'protected_amount' => $usage ? (string) $usage->amount : '',
            ],
        ]);
    }

    public function update(UpdateTransactionRequest $request, string $transaction, EditTransactionAction $edit): RedirectResponse
    {
        $user = $request->user();
        $original = $user->transactions()->findOrFail($transaction);

        try {
            $replacement = $edit->execute($user, $original, $request->validated());
        } catch (InvalidTransactionException|InvalidSavingsOperationException|InvalidJournalException $e) {
            $this->fail($e);
        }

        return to_route('transactions.show', $replacement->id);
    }

    public function cancel(Request $request, string $transaction, CancelTransactionAction $cancel): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $t = $request->user()->transactions()->findOrFail($transaction);

        try {
            $cancel->execute($request->user(), $t, $data['reason'] ?? null);
        } catch (InvalidTransactionException|InvalidSavingsOperationException|InvalidJournalException $e) {
            $this->fail($e);
        }

        return to_route('transactions.show', $t->id);
    }

    /** @return array<string, mixed> */
    private function formProps(User $user, ProtectedFundService $protectedFunds): array
    {
        $held = $protectedFunds->fundBalancesByAccount($user);

        $funds = $user->savingsFunds()->orderBy('name')->get(['id', 'name'])
            ->map(fn ($f) => [
                'id' => $f->id,
                'name' => $f->name,
                'by_account' => (object) ($held[$f->id] ?? []),
            ])
            ->values();

        $categories = $user->categories()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get(['id', 'name', 'category_type'])
            ->groupBy(fn ($c) => $c->category_type->value)
            ->map(fn ($group) => $group->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());

        return [
            'accounts' => $protectedFunds->accountOverview($user),
            'funds' => $funds,
            'categories' => [
                'income' => $categories->get('income', []),
                'expense' => $categories->get('expense', []),
            ],
        ];
    }

    private function fail(Throwable $e): never
    {
        throw match (true) {
            $e instanceof InsufficientBalanceException => ValidationException::withMessages(['amount' => $e->getMessage()]),
            $e instanceof InvalidSavingsOperationException => ValidationException::withMessages(['protected_amount' => $e->getMessage()]),
            default => ValidationException::withMessages(['form' => $e->getMessage()]),
        };
    }
}
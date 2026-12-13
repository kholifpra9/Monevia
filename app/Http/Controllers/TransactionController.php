<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Budgets\Services\BudgetAlertService;
use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\TransactionType;
use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use App\Support\TransactionPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(TransactionType::class)],
        ]);

        $transactions = $request->user()
            ->transactions()
            ->with(['category:id,name', 'fromAccount:id,name', 'toAccount:id,name'])
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('transaction_type', $type))
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Transaction $t) => TransactionPresenter::toArray($t));

        return Inertia::render('transactions/index', [
            'transactions' => $transactions,
            'filters' => ['type' => $filters['type'] ?? null],
        ]);
    }

    public function create(Request $request, ProtectedFundService $protectedFunds): Response
    {
        $user = $request->user();

        $accounts = $protectedFunds->accountOverview($user);   // id, name, balance, protected, available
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

        return Inertia::render('transactions/create', [
            'accounts' => $accounts,
            'funds' => $funds,
            'categories' => [
                'income' => $categories->get('income', []),
                'expense' => $categories->get('expense', []),
            ],
        ]);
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
        } catch (InsufficientBalanceException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        } catch (InvalidTransactionException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        } catch (InvalidSavingsOperationException $e) {
            throw ValidationException::withMessages(['protected_amount' => $e->getMessage()]);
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
}
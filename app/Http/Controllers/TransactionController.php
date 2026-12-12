<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Domain\Finance\Transactions\Actions\RecordExpenseAction;
use App\Domain\Finance\Transactions\Actions\RecordIncomeAction;
use App\Domain\Finance\Transactions\Actions\TransferMoneyAction;
use App\Domain\Finance\Transactions\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\TransactionType;
use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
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
            ->through(fn (Transaction $t) => [
                'id' => $t->id,
                'type' => $t->transaction_type->value,
                'status' => $t->status->value,
                'is_reversal' => $t->reversal_of_id !== null,
                'amount' => $t->amount,
                'transaction_date' => $t->transaction_date->toDateString(),
                'description' => $t->description,
                'counterparty_name' => $t->counterparty_name,
                'category' => $t->category?->name,
                'from_account' => $t->fromAccount?->name,
                'to_account' => $t->toAccount?->name,
            ]);

        return Inertia::render('transactions/index', [
            'transactions' => $transactions,
            'filters' => ['type' => $filters['type'] ?? null],
        ]);
    }

    public function create(Request $request, CalculateAccountBalanceService $balances): Response
    {
        $user = $request->user();

        $accounts = $user->accounts()->active()->orderBy('display_order')->get();
        $balanceMap = $balances->forAccounts($accounts);

        $categories = $user->categories()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get(['id', 'name', 'category_type'])
            ->groupBy(fn ($c) => $c->category_type->value)
            ->map(fn ($group) => $group->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());

        return Inertia::render('transactions/create', [
            'accounts' => $accounts->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'balance' => $balanceMap[$a->id],
            ])->values(),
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
    ): RedirectResponse {
        $user = $request->user();
        $data = $request->validated();

        try {
            match ($data['type']) {
                'income' => $income->execute($user, $data),
                'expense' => $expense->execute($user, $data),
                'transfer' => $transfer->execute($user, $data),
            };
        } catch (InsufficientBalanceException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        } catch (InvalidTransactionException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return to_route('transactions.index');
    }
}
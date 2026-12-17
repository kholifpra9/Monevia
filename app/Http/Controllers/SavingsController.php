<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Savings\Actions\AllocateProtectedFundAction;
use App\Domain\Finance\Savings\Actions\ArchiveSavingsFundAction;
use App\Domain\Finance\Savings\Actions\CreateSavingsFundAction;
use App\Domain\Finance\Savings\Actions\ReleaseProtectedFundAction;
use App\Domain\Finance\Savings\Actions\UpdateSavingsFundAction;
use App\Domain\Finance\Savings\Exceptions\DuplicateSavingsFundException;
use App\Domain\Finance\Savings\Exceptions\InsufficientFundException;
use App\Domain\Finance\Savings\Exceptions\InvalidSavingsOperationException;
use App\Domain\Finance\Savings\Services\ProtectedFundService;
use App\Domain\Finance\Savings\Services\SavingsProgressService;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Enums\SavingsEntryType;
use App\Enums\TransactionType;
use App\Http\Requests\FundMovementRequest;
use App\Http\Requests\StoreSavingsFundRequest;
use App\Http\Requests\UpdateSavingsFundRequest;
use App\Models\SavingsFundEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SavingsController extends Controller
{
    public function index(
        Request $request,
        FinancialPeriodService $periods,
        SavingsProgressService $progress,
        ProtectedFundService $protectedFunds,
    ): Response {
        $user = $request->user();
        $range = $periods->currentRange($user);

        $accounts = $protectedFunds->accountOverview($user);
        $liquid = array_sum(array_column($accounts, 'balance'));
        $protected = array_sum(array_column($accounts, 'protected'));

        return Inertia::render('savings/index', [
            'period' => [
                'start' => $range->start->toDateString(),
                'end' => $range->end->toDateString(),
            ],
            'funds' => $progress->forFunds($user, $range->start, $range->end),
            'totals' => [
                'liquid' => $liquid,
                'protected' => $protected,
                'available' => $liquid - $protected,
            ],
            'accounts' => $accounts,
            'archived_funds' => $user->savingsFunds()->where('status', 'archived')->orderBy('name')->get(['id', 'name'])->values()
        ]);
    }

    public function show(
        Request $request,
        string $fund,
        FinancialPeriodService $periods,
        SavingsProgressService $progress,
        ProtectedFundService $protectedFunds,
    ): Response {
        $user = $request->user();
        $fundModel = $user->savingsFunds()->findOrFail($fund);
        $range = $periods->currentRange($user);

        $summary = $progress->forFunds($user, $range->start, $range->end, $fundModel->id)[0] ?? null;
        $heldByAccount = $protectedFunds->fundBalancesByAccount($user)[$fundModel->id] ?? [];
        $accounts = collect($protectedFunds->accountOverview($user));

        $entries = $fundModel->entries()
            ->with(['account:id,name', 'linkedTransaction:id,transaction_type,reversal_of_id'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn (SavingsFundEntry $e) => [
                'id' => $e->id,
                'entry_type' => $e->entry_type->value,
                'kind' => $this->kind($e),
                'amount' => $e->amount,
                'transaction_date' => $e->transaction_date->toDateString(),
                'account' => $e->account->name,
                'notes' => $e->notes,
            ]);

        return Inertia::render('savings/show', [
            'fund' => $summary ?? [
                'id' => $fundModel->id,
                'name' => $fundModel->name,
                'notes' => $fundModel->notes,
                'target_amount' => $fundModel->target_amount,
                'balance' => 0,
                'target_progress' => 0,
                'monthly_target' => $fundModel->monthly_contribution_target,
                'contributed' => 0,
                'contribution_remaining' => $fundModel->monthly_contribution_target,
                'contribution_progress' => 0,
            ],
            'held_by_account' => $accounts
                ->filter(fn ($a) => ($heldByAccount[$a['id']] ?? 0) > 0)
                ->map(fn ($a) => ['id' => $a['id'], 'name' => $a['name'], 'held' => $heldByAccount[$a['id']]])
                ->values(),
            'allocate_options' => $accounts
                ->map(fn ($a) => ['id' => $a['id'], 'name' => $a['name'], 'limit' => max(0, $a['available'])])
                ->values(),
            'release_options' => $accounts
                ->filter(fn ($a) => ($heldByAccount[$a['id']] ?? 0) > 0)
                ->map(fn ($a) => ['id' => $a['id'], 'name' => $a['name'], 'limit' => $heldByAccount[$a['id']]])
                ->values(),
            'entries' => $entries,
            'fund_status' => $fundModel->status->value,
        ]);
    }

    public function store(StoreSavingsFundRequest $request, CreateSavingsFundAction $create): RedirectResponse
    {
        $d = $request->validated();

        try {
            $fund = $create->execute(
                $request->user(),
                $d['name'],
                (int) ($d['target_amount'] ?? 0),
                (int) ($d['monthly_contribution_target'] ?? 0),
                $d['notes'] ?? null,
                $d['initial_account_id'] ?? null,
                (int) ($d['initial_amount'] ?? 0),
            );
        } catch (DuplicateSavingsFundException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        } catch (InsufficientFundException $e) {
            throw ValidationException::withMessages(['initial_amount' => $e->getMessage()]);
        } catch (InvalidSavingsOperationException|InvalidTransactionException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return to_route('savings.show', $fund->id);
    }

    public function allocate(FundMovementRequest $request, string $fund, AllocateProtectedFundAction $allocate): RedirectResponse
    {
        $fundModel = $request->user()->savingsFunds()->findOrFail($fund);
        $d = $request->validated();

        try {
            $allocate->execute(
                $request->user(), $fundModel, $d['account_id'], (int) $d['amount'],
                $d['transaction_date'] ?? null, $d['notes'] ?? null,
            );
        } catch (InsufficientFundException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        } catch (InvalidSavingsOperationException|InvalidTransactionException $e) {
            throw ValidationException::withMessages(['account_id' => $e->getMessage()]);
        }

        return to_route('savings.show', $fundModel->id);
    }

    public function release(FundMovementRequest $request, string $fund, ReleaseProtectedFundAction $release): RedirectResponse
    {
        $fundModel = $request->user()->savingsFunds()->findOrFail($fund);
        $d = $request->validated();

        try {
            $release->execute(
                $request->user(), $fundModel, $d['account_id'], (int) $d['amount'],
                $d['transaction_date'] ?? null, $d['notes'] ?? null,
            );
        } catch (InsufficientFundException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        } catch (InvalidSavingsOperationException $e) {
            throw ValidationException::withMessages(['account_id' => $e->getMessage()]);
        }

        return to_route('savings.show', $fundModel->id);
    }

    private function kind(SavingsFundEntry $e): string
    {
        $linked = $e->linkedTransaction;

        return match (true) {
            $linked?->reversal_of_id !== null => 'reversal',
            $linked?->transaction_type === TransactionType::Transfer => 'transfer',
            $e->entry_type === SavingsEntryType::Release && $linked !== null => 'usage',
            $e->entry_type === SavingsEntryType::Release => 'release',
            default => 'allocation',
        };
    }

    public function update(UpdateSavingsFundRequest $request, string $fund, UpdateSavingsFundAction $update): RedirectResponse
    {
        $model = $request->user()->savingsFunds()->findOrFail($fund);
        $d = $request->validated();

        try {
            $update->execute($request->user(), $model, $d['name'], (int) ($d['target_amount'] ?? 0), (int) ($d['monthly_contribution_target'] ?? 0), $d['notes'] ?? null);
        } catch (DuplicateSavingsFundException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return to_route('savings.show', $model->id);
    }

    public function archive(Request $request, string $fund, ArchiveSavingsFundAction $action): RedirectResponse
    {
        $model = $request->user()->savingsFunds()->findOrFail($fund);

        try {
            $action->archive($request->user(), $model);
        } catch (InvalidSavingsOperationException $e) {
            throw ValidationException::withMessages(['form' => $e->getMessage()]);
        }

        return to_route('savings.index');
    }

    public function restore(Request $request, string $fund, ArchiveSavingsFundAction $action): RedirectResponse
    {
        $action->restore($request->user(), $request->user()->savingsFunds()->findOrFail($fund));

        return to_route('savings.show', $fund);
    }
}
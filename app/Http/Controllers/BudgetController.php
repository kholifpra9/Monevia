<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Budgets\Actions\AddBudgetCategoryAction;
use App\Domain\Finance\Budgets\Actions\UpdateBudgetPlanAction;
use App\Domain\Finance\Budgets\Exceptions\InvalidBudgetException;
use App\Domain\Finance\Budgets\Services\BudgetProgressService;
use App\Domain\Finance\Budgets\Services\BudgetSnapshotService;
use App\Domain\Finance\Categories\Exceptions\DuplicateCategoryException;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Http\Requests\StoreBudgetCategoryRequest;
use App\Http\Requests\UpdateBudgetRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(
        Request $request,
        FinancialPeriodService $periods,
        BudgetSnapshotService $snapshots,
        BudgetProgressService $progress,
    ): Response {
        $user = $request->user();

        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['current', 'previous'])],
        ]);
        $key = $filters['period'] ?? 'current';

        $range = $key === 'previous' ? $periods->previousRange($user) : $periods->currentRange($user);
        $period = $periods->resolve($user, $range->start);

        if ($key === 'current') {
            $snapshots->ensureFor($user, $period);
        }

        $plan = $snapshots->ensurePlan($user)->load('items');
        $planAmounts = $plan->items->pluck('budget_amount', 'category_id');

        $categories = $user->categories()
            ->where('category_type', 'expense')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get(['id', 'name'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'plan_amount' => (int) ($planAmounts[$c->id] ?? 0),
            ])
            ->values();

        return Inertia::render('budgets/index', [
            'selected_period' => [
                'key' => $key,
                'start' => $range->start->toDateString(),
                'end' => $range->end->toDateString(),
            ],
            'progress' => $progress->forPeriod($user, $period),
            'categories' => $categories,
        ]);
    }

    public function storeCategory(StoreBudgetCategoryRequest $request, AddBudgetCategoryAction $add): RedirectResponse
    {
        $data = $request->validated();

        try {
            $add->execute($request->user(), $data['name'], (int) ($data['amount'] ?? 0), $data['apply_to']);
        } catch (DuplicateCategoryException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return to_route('budgets.index');
    }

    public function update(UpdateBudgetRequest $request, UpdateBudgetPlanAction $update): RedirectResponse
    {
        $data = $request->validated();

        try {
            $update->execute($request->user(), $data['items'], $data['apply_to']);
        } catch (InvalidBudgetException $e) {
            throw ValidationException::withMessages(['items' => $e->getMessage()]);
        }

        return to_route('budgets.index');
    }
}
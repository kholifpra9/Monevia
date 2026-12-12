<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Budgets\Services\BudgetProgressService;
use App\Domain\Finance\Budgets\Services\BudgetSnapshotService;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Dashboard\Services\DashboardOverviewService;
use App\Support\TransactionPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardOverviewService $overview,
        FinancialPeriodService $periods,
        BudgetProgressService $budgetProgress,
        BudgetSnapshotService $snapshots
    ): Response {
        $user = $request->user();

        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['current', 'previous', 'custom'])],
            'from' => ['required_if:period,custom', 'nullable', 'date'],
            'to' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:from'],
        ]);

        $key = $filters['period'] ?? 'current';

        if ($key === 'custom') {
            $from = CarbonImmutable::parse($filters['from']);
            $to = CarbonImmutable::parse($filters['to']);
        } else {
            $range = $key === 'previous' ? $periods->previousRange($user) : $periods->currentRange($user);
            $from = $range->start;
            $to = $range->end;
        }
        
        $budgetOverview = null;

        if ($key !== 'custom') {
            $periodRow = $periods->resolve($user, $from);

            if ($key === 'current') {
                $snapshots->ensureFor($user, $periodRow);
            }

            $full = $budgetProgress->forPeriod($user, $periodRow);

            if ($full['has_budget']) {
                $budgetOverview = [
                    'totals' => $full['totals'],
                    'items' => collect($full['items'])->sortByDesc('progress')->take(5)->values(),
                ];
            }
        }

        $recent = $user->transactions()
            ->with(['category:id,name', 'fromAccount:id,name', 'toAccount:id,name'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($t) => TransactionPresenter::toArray($t))
            ->values();

        return Inertia::render('dashboard', [
            'overview' => $overview->build($user, $from, $to),
            'selected_period' => [
                'key' => $key,
                'start' => $from->toDateString(),
                'end' => $to->toDateString(),
            ],
            'recent_transactions' => $recent,
            'budget_overview' => $budgetOverview,
        ]);
    }
}
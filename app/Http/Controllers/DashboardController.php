<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Dashboard\Services\DashboardOverviewService;
use App\Support\TransactionPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardOverviewService $overview): Response
    {
        $user = $request->user();

        $from = CarbonImmutable::now()->startOfMonth();
        $to = $from->endOfMonth();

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
            'recent_transactions' => $recent,
        ]);
    }
}
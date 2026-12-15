<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Reports\Services\ReportRangeService;
use App\Domain\Finance\Reports\Services\ReportService;
use App\Http\Requests\ReportRequest;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(ReportRequest $request, ReportRangeService $ranges, ReportService $reports): Response
    {
        $user = $request->user();
        $range = $ranges->resolve($user, $request->validated());

        return Inertia::render('reports/index', ['range' => $range->toProps()] + $reports->build($user, $range));
    }
}
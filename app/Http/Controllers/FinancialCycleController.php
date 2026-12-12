<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Cycles\Actions\ChangeFinancialCycleAction;
use App\Domain\Finance\Cycles\Exceptions\CycleChangeNeedsConfirmationException;
use App\Domain\Finance\Cycles\Exceptions\InvalidCycleChangeException;
use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Enums\CycleType;
use App\Http\Requests\UpdateFinancialCycleRequest;
use App\Models\FinancialCycleSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FinancialCycleController extends Controller
{
    public function edit(Request $request, FinancialPeriodService $periods): Response
    {
        $user = $request->user();

        // Dipanggil dulu agar pengaturan default pasti sudah ada sebelum riwayat dibaca
        $current = $periods->currentRange($user);

        $history = FinancialCycleSetting::query()
            ->where('user_id', $user->id)
            ->orderByDesc('effective_from')
            ->get()
            ->map(fn (FinancialCycleSetting $s) => [
                'id' => $s->id,
                'cycle_type' => $s->cycle_type->value,
                'anchor_day' => $s->anchor_day,
                'effective_from' => $s->effective_from->toDateString(),
                'cycle_label' => $s->cycle_label,
                'is_initial' => $s->effective_from->toDateString() === FinancialCycleSetting::EPOCH,
            ])
            ->values();

        return Inertia::render('settings/financial-cycle', [
            'current_period' => [
                'start' => $current->start->toDateString(),
                'end' => $current->end->toDateString(),
            ],
            'active_rule' => [
                'cycle_type' => $current->rule->type->value,
                'anchor_day' => $current->rule->anchorDay,
            ],
            'history' => $history,
        ]);
    }

    public function update(UpdateFinancialCycleRequest $request, ChangeFinancialCycleAction $change): RedirectResponse
    {
        $data = $request->validated();

        try {
            $change->execute(
                $request->user(),
                CycleType::from($data['cycle_type']),
                isset($data['anchor_day']) ? (int) $data['anchor_day'] : null,
                $data['effective_from'],
                $data['cycle_label'] ?? null,
                (bool) ($data['confirm'] ?? false),
            );
        } catch (CycleChangeNeedsConfirmationException $e) {
            throw ValidationException::withMessages(['confirm' => $e->getMessage()]);
        } catch (InvalidCycleChangeException $e) {
            throw ValidationException::withMessages(['effective_from' => $e->getMessage()]);
        }

        return to_route('financial-cycle.edit');
    }
}
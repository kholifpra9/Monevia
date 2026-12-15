<?php

namespace App\Domain\Finance\Transactions\Services;

use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Transactions\Data\TransactionFilters;
use App\Enums\TransactionType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class TransactionFilterService
{
    public function __construct(
        private readonly FinancialPeriodService $periods,
    ) {}

    /** @param  array<string, mixed>  $input  hasil validasi TransactionFilterRequest */
    public function fromInput(User $user, array $input): TransactionFilters
    {
        $range = $input['range'] ?? 'all';
        $today = CarbonImmutable::today();

        [$from, $to] = match ($range) {
            'today' => [$today, $today],
            'week' => [$today->startOfWeek(CarbonInterface::MONDAY), $today->endOfWeek(CarbonInterface::SUNDAY)],
            'period' => $this->periodRange($this->periods->currentRange($user)),
            'previous_period' => $this->periodRange($this->periods->previousRange($user)),
            'custom' => [CarbonImmutable::parse($input['from']), CarbonImmutable::parse($input['to'])],
            default => [null, null],
        };

        $search = isset($input['q']) ? trim((string) $input['q']) : null;

        return new TransactionFilters(
            range: $range,
            from: $from?->startOfDay(),
            to: $to?->startOfDay(),
            type: isset($input['type']) ? TransactionType::from($input['type']) : null,
            accountId: $input['account_id'] ?? null,
            categoryId: $input['category_id'] ?? null,
            minAmount: isset($input['min_amount']) ? (int) $input['min_amount'] : null,
            maxAmount: isset($input['max_amount']) ? (int) $input['max_amount'] : null,
            search: $search === '' ? null : $search,
        );
    }

    /** Menambahkan kondisi filter. Pembatasan user_id tetap tanggung jawab pemanggil. */
    public function apply(Builder $query, TransactionFilters $f): Builder
    {
        return $query
            ->when($f->type, fn (Builder $q, TransactionType $type) => $q->where('transaction_type', $type->value))
            ->when($f->accountId, fn (Builder $q, string $id) => $q->where(
                fn (Builder $w) => $w->where('from_account_id', $id)->orWhere('to_account_id', $id)
            ))
            ->when($f->categoryId, fn (Builder $q, string $id) => $q->where('category_id', $id))
            ->when($f->minAmount !== null, fn (Builder $q) => $q->where('amount', '>=', $f->minAmount))
            ->when($f->maxAmount !== null, fn (Builder $q) => $q->where('amount', '<=', $f->maxAmount))
            ->when($f->from, fn (Builder $q, CarbonImmutable $d) => $q->where('transaction_date', '>=', $d->toDateString()))
            ->when($f->to, fn (Builder $q, CarbonImmutable $d) => $q->where('transaction_date', '<=', $d->toDateString()))
            ->when($f->search, function (Builder $q, string $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';

                return $q->where(
                    fn (Builder $w) => $w->where('description', 'ilike', $like)->orWhere('counterparty_name', 'ilike', $like)
                );
            });
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function periodRange(\App\Domain\Finance\Cycles\Data\PeriodRange $range): array
    {
        return [$range->start, $range->end];
    }
}
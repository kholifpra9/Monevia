<?php

namespace App\Domain\Finance\Transactions\Data;

use App\Enums\TransactionType;
use Carbon\CarbonImmutable;

final readonly class TransactionFilters
{
    public function __construct(
        public string $range = 'all',
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public ?TransactionType $type = null,
        public ?string $accountId = null,
        public ?string $categoryId = null,
        public ?int $minAmount = null,
        public ?int $maxAmount = null,
        public ?string $search = null,
    ) {}

    /** @return array<string, string> nilai untuk form di frontend (kosong = string kosong) */
    public function toProps(): array
    {
        $custom = $this->range === 'custom';

        return [
            'range' => $this->range,
            'from' => $custom ? ($this->from?->toDateString() ?? '') : '',
            'to' => $custom ? ($this->to?->toDateString() ?? '') : '',
            'type' => $this->type?->value ?? '',
            'account_id' => $this->accountId ?? '',
            'category_id' => $this->categoryId ?? '',
            'min_amount' => $this->minAmount !== null ? (string) $this->minAmount : '',
            'max_amount' => $this->maxAmount !== null ? (string) $this->maxAmount : '',
            'q' => $this->search ?? '',
        ];
    }

    /** @return array{start: string, end: string}|null rentang tanggal yang benar-benar dipakai */
    public function resolvedRange(): ?array
    {
        return $this->from && $this->to
            ? ['start' => $this->from->toDateString(), 'end' => $this->to->toDateString()]
            : null;
    }
}
<?php

namespace App\Domain\Finance\Reports\Data;

use Carbon\CarbonImmutable;

final readonly class ReportRange
{
    public function __construct(
        public string $key,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        /** true bila rentang sama dengan satu periode keuangan (anggaran dan target kontribusi berlaku) */
        public bool $aligned,
    ) {}

    /** @return array{key: string, start: string, end: string, aligned: bool} */
    public function toProps(): array
    {
        return [
            'key' => $this->key,
            'start' => $this->start->toDateString(),
            'end' => $this->end->toDateString(),
            'aligned' => $this->aligned,
        ];
    }
}
<?php

namespace App\Domain\Finance\Cycles\Data;

use Carbon\CarbonImmutable;

final readonly class PeriodRange
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public CycleRule $rule,
    ) {}
}
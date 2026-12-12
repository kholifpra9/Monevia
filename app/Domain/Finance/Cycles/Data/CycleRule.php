<?php

namespace App\Domain\Finance\Cycles\Data;

use App\Enums\CycleType;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final readonly class CycleRule
{
    public function __construct(
        public CycleType $type,
        public ?int $anchorDay,
        public CarbonImmutable $effectiveFrom,
        public ?string $settingId = null,
    ) {
        if ($type !== CycleType::CalendarMonthly && ($anchorDay === null || $anchorDay < 1 || $anchorDay > 31)) {
            throw new InvalidArgumentException('Tanggal anchor harus antara 1 dan 31.');
        }
    }

    public function anchor(): int
    {
        return $this->type === CycleType::CalendarMonthly ? 1 : $this->anchorDay;
    }
}
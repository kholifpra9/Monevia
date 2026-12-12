<?php

namespace App\Domain\Finance\Ledger\Data;

final readonly class JournalLine
{
    public function __construct(
        public string $ledgerAccountId,
        public int $debit = 0,
        public int $credit = 0,
        public ?string $description = null,
    ) {}
}
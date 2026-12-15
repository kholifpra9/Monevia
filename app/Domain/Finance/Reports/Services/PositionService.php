<?php

namespace App\Domain\Finance\Reports\Services;

use App\Domain\Finance\Reports\Services\Concerns\LedgerQueries;
use App\Models\Account;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PositionService
{
    use LedgerQueries;

    private const MOVEMENT_LABELS = [
        'opening_balance' => 'Saldo awal rekening baru',
        'income' => 'Pemasukan',
        'expense' => 'Pengeluaran',
        'adjustment' => 'Penyesuaian saldo',
        'loan_disbursement' => 'Pinjaman diberikan',
        'loan_repayment' => 'Pembayaran piutang diterima',
        'borrowing' => 'Pinjaman diterima',
        'borrowing_repayment' => 'Pembayaran utang',
        'transfer' => 'Transfer antar rekening',   // seharusnya selalu 0; bila tidak, tampil sebagai tanda masalah
    ];

    /**
     * Posisi keuangan pada akhir tanggal tertentu.
     *
     * @return array{liquid: int, receivables: int, payables: int, net_position: int, protected: int, available: int}
     */
    public function asOf(User $user, CarbonInterface $date): array
    {
        $day = $date->toDateString();
        $ledgerIds = $this->accountLedgerIds($user);

        $liquid = $ledgerIds === [] ? 0 : (int) $this->entries($user)
            ->whereIn('je.ledger_account_id', $ledgerIds)
            ->where('t.transaction_date', '<=', $day)
            ->selectRaw('COALESCE(SUM(je.debit_amount - je.credit_amount), 0) AS total')
            ->value('total');

        $loans = $this->entries($user)
            ->join('loans as l', 'l.ledger_account_id', '=', 'je.ledger_account_id')
            ->where('t.transaction_date', '<=', $day)
            ->groupBy('l.direction')
            ->selectRaw('l.direction AS direction, SUM(je.debit_amount) AS debit, SUM(je.credit_amount) AS credit')
            ->get()
            ->keyBy('direction');

        $receivables = $loans->has('lending') ? (int) $loans['lending']->debit - (int) $loans['lending']->credit : 0;
        $payables = $loans->has('borrowing') ? (int) $loans['borrowing']->credit - (int) $loans['borrowing']->debit : 0;

        $protected = (int) DB::table('savings_fund_entries')
            ->where('user_id', $user->id)
            ->where('transaction_date', '<=', $day)
            ->selectRaw("COALESCE(SUM(CASE WHEN entry_type = 'allocation' THEN amount ELSE -amount END), 0) AS total")
            ->value('total');

        return [
            'liquid' => $liquid,
            'receivables' => $receivables,
            'payables' => $payables,
            'net_position' => $liquid + $receivables - $payables,
            'protected' => $protected,
            'available' => $liquid - $protected,
        ];
    }

    /**
     * Saldo awal + pergerakan = saldo akhir. Saldo akhir dihitung terpisah sebagai pembanding.
     *
     * @return array{opening: int, lines: list<array{key: string, label: string, amount: int}>, closing: int, reconciled: bool}
     */
    public function reconciliation(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $opening = $this->asOf($user, $from->subDay())['liquid'];
        $closing = $this->asOf($user, $to)['liquid'];
        $ledgerIds = $this->accountLedgerIds($user);

        $net = $ledgerIds === [] ? collect() : $this->entries($user)
            ->whereIn('je.ledger_account_id', $ledgerIds)
            ->whereBetween('t.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('t.transaction_type')
            ->selectRaw('t.transaction_type AS type, SUM(je.debit_amount - je.credit_amount) AS net')
            ->get()
            ->pluck('net', 'type');

        $lines = [];

        foreach (self::MOVEMENT_LABELS as $type => $label) {
            $amount = (int) ($net[$type] ?? 0);

            if ($amount !== 0) {
                $lines[] = ['key' => $type, 'label' => $label, 'amount' => $amount];
            }
        }

        return [
            'opening' => $opening,
            'lines' => $lines,
            'closing' => $closing,
            'reconciled' => $opening + array_sum(array_column($lines, 'amount')) === $closing,
        ];
    }

    /**
     * Laporan saldo per rekening. Arus masuk/keluar mengecualikan transaksi yang dibatalkan beserta
     * pembatalannya (keduanya meniadakan satu sama lain), jadi tidak tampil sebagai arus semu.
     *
     * @return array{items: list<array<string, mixed>>, totals: array{opening: int, inflow: int, outflow: int, closing: int}}
     */
    public function accountBalances(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $accounts = Account::query()->where('user_id', $user->id)->orderBy('display_order')->get();
        $ids = $accounts->pluck('ledger_account_id')->all();
        $f = $from->toDateString();

        $rows = $ids === [] ? collect() : $this->entries($user)
            ->whereIn('je.ledger_account_id', $ids)
            ->where('t.transaction_date', '<=', $to->toDateString())
            ->groupBy('je.ledger_account_id')
            ->selectRaw(<<<'SQL'
                je.ledger_account_id AS ledger_id,
                COALESCE(SUM(CASE WHEN t.transaction_date < ? THEN je.debit_amount - je.credit_amount ELSE 0 END), 0) AS opening,
                COALESCE(SUM(CASE WHEN t.transaction_date >= ? AND t.status <> 'reversed' AND t.reversal_of_id IS NULL THEN je.debit_amount ELSE 0 END), 0) AS inflow,
                COALESCE(SUM(CASE WHEN t.transaction_date >= ? AND t.status <> 'reversed' AND t.reversal_of_id IS NULL THEN je.credit_amount ELSE 0 END), 0) AS outflow
            SQL, [$f, $f, $f])
            ->get()
            ->keyBy('ledger_id');

        $items = [];
        $totals = ['opening' => 0, 'inflow' => 0, 'outflow' => 0, 'closing' => 0];

        foreach ($accounts as $account) {
            $row = $rows->get($account->ledger_account_id);
            $opening = (int) ($row->opening ?? 0);
            $inflow = (int) ($row->inflow ?? 0);
            $outflow = (int) ($row->outflow ?? 0);
            $closing = $opening + $inflow - $outflow;

            // Rekening arsip yang tidak punya apa-apa pada rentang ini tidak perlu ditampilkan
            if ($account->status->value === 'archived' && $opening === 0 && $inflow === 0 && $outflow === 0 && $closing === 0) {
                continue;
            }

            $items[] = [
                'id' => $account->id,
                'name' => $account->name,
                'account_type' => $account->account_type->value,
                'status' => $account->status->value,
                'opening' => $opening,
                'inflow' => $inflow,
                'outflow' => $outflow,
                'closing' => $closing,
            ];

            $totals['opening'] += $opening;
            $totals['inflow'] += $inflow;
            $totals['outflow'] += $outflow;
            $totals['closing'] += $closing;
        }

        return ['items' => $items, 'totals' => $totals];
    }
}
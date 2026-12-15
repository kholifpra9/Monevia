<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Reports\Services\CashFlowService;
use App\Domain\Finance\Reports\Services\PositionService;
use App\Domain\Finance\Reports\Services\ReportRangeService;
use App\Domain\Finance\Transactions\Services\TransactionFilterService;
use App\Http\Requests\ReportRequest;
use App\Http\Requests\TransactionFilterRequest;
use App\Models\Transaction;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private const TYPE_LABELS = [
        'income' => 'Pemasukan',
        'expense' => 'Pengeluaran',
        'transfer' => 'Transfer',
        'adjustment' => 'Penyesuaian',
        'opening_balance' => 'Saldo Awal',
        'loan_disbursement' => 'Pinjaman Diberikan',
        'loan_repayment' => 'Pembayaran Piutang',
        'borrowing' => 'Pinjaman Diterima',
        'borrowing_repayment' => 'Pembayaran Utang',
    ];

    /** Mengikuti filter yang sama dengan halaman riwayat transaksi. */
    public function transactions(TransactionFilterRequest $request, TransactionFilterService $filters): StreamedResponse
    {
        $user = $request->user();
        $filter = $filters->fromInput($user, $request->validated());

        $query = $filters
            ->apply(
                Transaction::query()
                    ->where('user_id', $user->id)
                    ->with(['category:id,name', 'fromAccount:id,name', 'toAccount:id,name']),
                $filter,
            )
            ->orderBy('transaction_date')
            ->orderBy('created_at')
            ->orderBy('id');

        return $this->csv(
            'transaksi-'.now()->format('Ymd').'.csv',
            ['tanggal', 'jenis', 'status', 'pembatalan', 'nominal', 'rekening_asal', 'rekening_tujuan', 'kategori', 'pihak_terkait', 'catatan', 'id'],
            function () use ($query) {
                foreach ($query->lazy(500) as $t) {
                    yield [
                        $t->transaction_date->toDateString(),
                        self::TYPE_LABELS[$t->transaction_type->value] ?? $t->transaction_type->value,
                        $t->status->value,
                        $t->reversal_of_id !== null ? 'ya' : 'tidak',
                        $t->amount,
                        $t->fromAccount?->name,
                        $t->toAccount?->name,
                        $t->category?->name,
                        $t->counterparty_name,
                        $t->description,
                        $t->id,
                    ];
                }
            },
        );
    }

    public function report(
        ReportRequest $request,
        string $section,
        ReportRangeService $ranges,
        CashFlowService $cashFlow,
        PositionService $position,
    ): StreamedResponse {
        $user = $request->user();
        $range = $ranges->resolve($user, $request->validated());
        $suffix = $range->start->format('Ymd').'-'.$range->end->format('Ymd');

        if ($section === 'categories') {
            $data = $cashFlow->byCategory($user, $range->start, $range->end);

            return $this->csv("laporan-kategori-{$suffix}.csv", ['jenis', 'kategori', 'nominal', 'persen'], function () use ($data) {
                foreach (['income' => 'Pemasukan', 'expense' => 'Pengeluaran'] as $key => $label) {
                    foreach ($data[$key]['items'] as $item) {
                        yield [$label, $item['name'], $item['amount'], $item['share']];
                    }
                }
            });
        }

        $data = $position->accountBalances($user, $range->start, $range->end);

        return $this->csv("laporan-rekening-{$suffix}.csv", ['rekening', 'jenis', 'saldo_awal', 'masuk', 'keluar', 'saldo_akhir'], function () use ($data) {
            foreach ($data['items'] as $item) {
                yield [$item['name'], $item['account_type'], $item['opening'], $item['inflow'], $item['outflow'], $item['closing']];
            }
        });
    }

    /** @param  list<string>  $header */
    private function csv(string $filename, array $header, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, $header, ',', '"', '');

            foreach ($rows() as $row) {
                fputcsv($out, array_map($this->safe(...), $row), ',', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Mencegah formula injection: sel teks yang diawali = + - @ diberi awalan apostrof. */
    private function safe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
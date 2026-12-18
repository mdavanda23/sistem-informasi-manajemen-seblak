<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        $outletId = (int) auth()->user()->outlet_id;
        [$startDate, $endDate, $cashierId, $paymentMethod] = $this->resolveFilters($request);

        $data = $this->buildReportData($outletId, $startDate, $endDate, $cashierId, $paymentMethod);

        $cashiers = User::where('outlet_id', $outletId)
            ->where('role', 'kasir')
            ->orderBy('name')
            ->get(['id', 'name']);

        $paymentOptions = [
            'tunai'    => 'Tunai',
            'qris'     => 'QRIS',
            'transfer' => 'Transfer',
        ];

        return view('owner.sales-reports.index', array_merge($data, [
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'cashierId'      => $cashierId,
            'paymentMethod'  => $paymentMethod,
            'cashiers'       => $cashiers,
            'paymentOptions' => $paymentOptions,
        ]));
    }

    public function export(Request $request): StreamedResponse
    {
        $outletId = (int) auth()->user()->outlet_id;
        [$startDate, $endDate, $cashierId, $paymentMethod] = $this->resolveFilters($request);

        $data     = $this->buildReportData($outletId, $startDate, $endDate, $cashierId, $paymentMethod);
        $filename = 'laporan-penjualan-' . $startDate->format('Ymd') . '-' . $endDate->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($data, $startDate, $endDate) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Periode',
                $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y'),
            ], ';');

            fputcsv($handle, ['Total Omzet', $data['omzet']], ';');
            fputcsv($handle, ['Transaksi Lunas', $data['trxCount']], ';');
            fputcsv($handle, ['Estimasi HPP', $data['hpp']], ';');
            fputcsv($handle, ['Estimasi Laba', $data['laba']], ';');
            fputcsv($handle, ['Rata-rata Transaksi', $data['avgTrx']], ';');
            fputcsv($handle, [], ';');

            fputcsv($handle, [
                'Tanggal',
                'Transaksi',
                'Omzet',
                'Estimasi HPP',
                'Estimasi Laba',
                'Margin (%)',
            ], ';');

            foreach ($data['dailyRows'] as $row) {
                fputcsv($handle, [
                    $row['date_label'],
                    $row['count'],
                    $row['omzet'],
                    $row['hpp'],
                    $row['laba'],
                    $row['margin'],
                ], ';');
            }

            fputcsv($handle, [
                'TOTAL PERIODE',
                $data['trxCount'],
                $data['omzet'],
                $data['hpp'],
                $data['laba'],
                $data['margin'],
            ], ';');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ---------- helper ----------

    private function resolveFilters(Request $request): array
    {
        $defaultEnd   = now()->endOfDay();
        $defaultStart = now()->startOfDay()->subDays(6);

        try {
            $startDate = $request->filled('start_date')
                ? Carbon::parse($request->query('start_date'))->startOfDay()
                : $defaultStart;
        } catch (\Throwable) {
            $startDate = $defaultStart;
        }

        try {
            $endDate = $request->filled('end_date')
                ? Carbon::parse($request->query('end_date'))->endOfDay()
                : $defaultEnd;
        } catch (\Throwable) {
            $endDate = $defaultEnd;
        }

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $cashierId = $request->filled('cashier_id') ? (int) $request->query('cashier_id') : null;

        $rawMethod = strtolower(trim((string) $request->query('payment_method', '')));
        $paymentMethod = match ($rawMethod) {
            'tunai', 'cash' => 'tunai',
            'qris'          => 'qris',
            'transfer', 'bank_transfer' => 'transfer',
            default         => '',
        };

        return [$startDate, $endDate, $cashierId, $paymentMethod];
    }

    private function applyTxFilters($query, int $outletId, Carbon $start, Carbon $end, ?int $cashierId, string $paymentMethod)
    {
        $query->where('outlet_id', $outletId)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end]);

        if ($cashierId) {
            $query->where('user_id', $cashierId);
        }

        if ($paymentMethod !== '') {
            $matchedMethods = match ($paymentMethod) {
                'tunai'    => ['tunai', 'cash', 'Tunai', 'Cash'],
                'qris'     => ['qris', 'QRIS', 'Qris'],
                'transfer' => ['transfer', 'bank_transfer', 'Transfer', 'Bank Transfer'],
                default    => [$paymentMethod],
            };
            $query->whereIn('payment_method', $matchedMethods);
        }

        return $query;
    }

    private function buildReportData(int $outletId, Carbon $startDate, Carbon $endDate, ?int $cashierId, string $paymentMethod): array
    {
        $txQuery = $this->applyTxFilters(
            Transaction::query(),
            $outletId,
            $startDate,
            $endDate,
            $cashierId,
            $paymentMethod
        );

        $omzet    = (int) (clone $txQuery)->sum('total');
        $trxCount = (int) (clone $txQuery)->count();
        $avgTrx   = $trxCount > 0 ? (int) round($omzet / $trxCount) : 0;

        $itemAgg = TransactionItem::whereHas('transaction', fn ($q) => $this->applyTxFilters(
                $q,
                $outletId,
                $startDate,
                $endDate,
                $cashierId,
                $paymentMethod
            ))
            ->selectRaw('COALESCE(SUM(cost_price * quantity), 0) as hpp, COALESCE(SUM(subtotal - (cost_price * quantity)), 0) as laba')
            ->first();

        $hpp    = (int) ($itemAgg->hpp ?? 0);
        $laba   = (int) ($itemAgg->laba ?? 0);
        $margin = $omzet > 0 ? (int) round(($laba / $omzet) * 100) : 0;

        // Bandingkan dengan periode sebelumnya dengan durasi hari yang sama
        $daySpan    = max(1, $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1);
        $prevEnd    = $startDate->copy()->subSecond();
        $prevStart  = $prevEnd->copy()->subDays($daySpan)->startOfDay();

        $prevTxQuery = $this->applyTxFilters(
            Transaction::query(),
            $outletId,
            $prevStart,
            $prevEnd,
            $cashierId,
            $paymentMethod
        );

        $prevOmzet = (int) (clone $prevTxQuery)->sum('total');
        $prevCount = (int) (clone $prevTxQuery)->count();

        [$omzetNote, $omzetClass] = $this->diffNote($this->pct($omzet, $prevOmzet), 'dari periode lalu');

        $diffCount  = $trxCount - $prevCount;
        $countNote  = $prevCount === 0 && $trxCount === 0
            ? 'Belum ada data pembanding'
            : ($diffCount >= 0 ? "↑ {$diffCount} transaksi dari periode lalu" : '↓ ' . abs($diffCount) . ' transaksi dari periode lalu');
        $countClass = $prevCount === 0 && $trxCount === 0
            ? 'text-slate-500'
            : ($diffCount >= 0 ? 'text-emerald-700' : 'text-red-600');

        // Agregasi harian untuk grafik & tabel rincian
        $txByDay = $this->applyTxFilters(
            Transaction::query(),
            $outletId,
            $startDate,
            $endDate,
            $cashierId,
            $paymentMethod
        )
            ->selectRaw('DATE(paid_at) as d, COUNT(*) as cnt, COALESCE(SUM(total), 0) as omzet')
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $itemByDay = TransactionItem::join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transactions.outlet_id', $outletId)
            ->where('transactions.status', 'paid')
            ->whereBetween('transactions.paid_at', [$startDate, $endDate])
            ->when($cashierId, fn ($q) => $q->where('transactions.user_id', $cashierId))
            ->when($paymentMethod !== '', function ($q) use ($paymentMethod) {
                $matchedMethods = match ($paymentMethod) {
                    'tunai'    => ['tunai', 'cash', 'Tunai', 'Cash'],
                    'qris'     => ['qris', 'QRIS', 'Qris'],
                    'transfer' => ['transfer', 'bank_transfer', 'Transfer', 'Bank Transfer'],
                    default    => [$paymentMethod],
                };
                $q->whereIn('transactions.payment_method', $matchedMethods);
            })
            ->selectRaw('DATE(transactions.paid_at) as d, COALESCE(SUM(transaction_items.cost_price * transaction_items.quantity), 0) as hpp, COALESCE(SUM(transaction_items.subtotal - (transaction_items.cost_price * transaction_items.quantity)), 0) as laba')
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $period    = CarbonPeriod::create($startDate->copy()->startOfDay(), $endDate->copy()->startOfDay());
        $dailyRows = [];

        foreach ($period as $date) {
            $key      = $date->toDateString();
            $dOmzet   = (int) ($txByDay[$key]->omzet ?? 0);
            $dCount   = (int) ($txByDay[$key]->cnt ?? 0);
            $dHpp     = (int) ($itemByDay[$key]->hpp ?? 0);
            $dLaba    = (int) ($itemByDay[$key]->laba ?? 0);
            $dMargin  = $dOmzet > 0 ? (int) round(($dLaba / $dOmzet) * 100) : 0;

            $dailyRows[] = [
                'date_key'   => $key,
                'short_day'  => $date->translatedFormat('D'),
                'date_label' => $date->translatedFormat('d M Y'),
                'count'      => $dCount,
                'omzet'      => $dOmzet,
                'hpp'        => $dHpp,
                'laba'       => $dLaba,
                'margin'     => $dMargin,
            ];
        }

        $maxVal  = max(0, ...array_column($dailyRows, 'omzet'));
        $step    = max(500000, (int) ceil($maxVal / 3 / 500000) * 500000);
        $axisMax = $step * 3;
        $ticks   = [];
        for ($i = 3; $i >= 0; $i--) {
            $v = $step * $i;
            $ticks[] = $v === 0 ? '0' : number_format($v / 1000000, $v % 1000000 ? 1 : 0, ',', '.') . ' jt';
        }

        // Breakdown metode pembayaran
        $rawPayments = $this->applyTxFilters(
            Transaction::query(),
            $outletId,
            $startDate,
            $endDate,
            $cashierId,
            $paymentMethod
        )
            ->selectRaw('LOWER(COALESCE(payment_method, "")) as pm, COALESCE(SUM(total), 0) as total')
            ->groupBy('pm')
            ->pluck('total', 'pm');

        $bucketTotals = [
            'tunai'    => (int) (($rawPayments['tunai'] ?? 0) + ($rawPayments['cash'] ?? 0)),
            'qris'     => (int) ($rawPayments['qris'] ?? 0),
            'transfer' => (int) (($rawPayments['transfer'] ?? 0) + ($rawPayments['bank_transfer'] ?? 0)),
        ];

        $paymentLabels = [
            'tunai'    => 'Tunai',
            'qris'     => 'QRIS',
            'transfer' => 'Transfer',
        ];

        $payments = [];
        foreach ($paymentLabels as $key => $label) {
            $val = $bucketTotals[$key];
            $pct = $omzet > 0 ? (int) round(($val / $omzet) * 100) : 0;
            $payments[] = [
                'key'     => $key,
                'label'   => $label,
                'amount'  => $val,
                'percent' => $pct,
            ];
        }

        return [
            'omzet'       => $omzet,
            'trxCount'    => $trxCount,
            'hpp'         => $hpp,
            'laba'        => $laba,
            'margin'      => $margin,
            'avgTrx'      => $avgTrx,
            'omzetNote'   => $omzetNote,
            'omzetClass'  => $omzetClass,
            'countNote'   => $countNote,
            'countClass'  => $countClass,
            'dailyRows'   => $dailyRows,
            'axisMax'     => $axisMax,
            'ticks'       => $ticks,
            'payments'    => $payments,
        ];
    }

    private function pct(int|float $now, int|float $prev): ?float
    {
        return $prev > 0 ? round(($now - $prev) / $prev * 100, 1) : null;
    }

    private function diffNote(?float $pct, string $suffix): array
    {
        if ($pct === null) {
            return ['Belum ada data pembanding', 'text-slate-500'];
        }

        $arrow = $pct >= 0 ? '↑' : '↓';
        $class = $pct >= 0 ? 'text-emerald-700' : 'text-red-600';

        return ["{$arrow} " . number_format(abs($pct), 1, ',', '.') . "% {$suffix}", $class];
    }
}
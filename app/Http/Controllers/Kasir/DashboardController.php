<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user     = $request->user();
        $outletId = $user->outlet_id;
        $today    = now()->toDateString();

        $metrics = [
            'tx_count'     => 0,
            'paid_count'   => 0,
            'sales_total'  => 0.0,
            'avg_order'    => 0.0,
            'cash_total'   => 0.0,
            'cash_count'   => 0,
            'non_cash'     => 0.0,
            'non_cash_cnt' => 0,
        ];

        $recentTransactions = collect();
        $totalMyTransactions = 0;

        if (Schema::hasTable('transactions')) {
            $cashierCol = $this->cashierColumn();
            $amountCol  = $this->amountColumn();

            $baseMyTx = DB::table('transactions as t')
                ->when(
                    Schema::hasColumn('transactions', $cashierCol),
                    fn ($q) => $q->where("t.{$cashierCol}", $user->id)
                )
                ->when(
                    Schema::hasColumn('transactions', 'outlet_id') && $outletId,
                    fn ($q) => $q->where('t.outlet_id', $outletId)
                );

            $totalMyTransactions = (int) (clone $baseMyTx)->count();

            $recentTransactions = (clone $baseMyTx)
                ->orderByDesc('t.created_at')
                ->limit(5)
                ->get();

            $todayTx = (clone $baseMyTx)
                ->when(
                    Schema::hasColumn('transactions', 'created_at'),
                    fn ($q) => $q->whereDate('t.created_at', $today)
                );

            $metrics['tx_count'] = (int) (clone $todayTx)->count();

            $paidTx = (clone $todayTx)->when(
                Schema::hasColumn('transactions', 'status'),
                fn ($q) => $q->whereIn('t.status', ['paid', 'completed', 'settled', 'lunas'])
            );

            $metrics['paid_count']  = (int) (clone $paidTx)->count();
            $metrics['sales_total'] = $amountCol ? (float) (clone $paidTx)->sum("t.{$amountCol}") : 0.0;
            $metrics['avg_order']   = $metrics['paid_count'] > 0
                ? $metrics['sales_total'] / $metrics['paid_count']
                : 0.0;

            if (Schema::hasColumn('transactions', 'payment_method')) {
                $cashQuery = (clone $paidTx)->whereIn(DB::raw('LOWER(t.payment_method)'), ['cash', 'tunai']);
                $nonCashQuery = (clone $paidTx)->whereNotIn(DB::raw('LOWER(t.payment_method)'), ['cash', 'tunai']);

                $metrics['cash_count']   = (int) (clone $cashQuery)->count();
                $metrics['cash_total']   = $amountCol ? (float) (clone $cashQuery)->sum("t.{$amountCol}") : 0.0;
                $metrics['non_cash_cnt'] = (int) (clone $nonCashQuery)->count();
                $metrics['non_cash']     = $amountCol ? (float) (clone $nonCashQuery)->sum("t.{$amountCol}") : 0.0;
            } elseif ($amountCol) {
                $metrics['cash_total'] = $metrics['sales_total'];
                $metrics['cash_count'] = $metrics['paid_count'];
            }
        }

        $openingCash = (float) ($user->opening_cash ?? $user->initial_cash ?? 200000);
        $estimatedDrawerCash = $openingCash + $metrics['cash_total'];

        $lowStockAlerts = $this->getLowStockAlerts($outletId);

        $shiftLabel = $user->shift_label ?? 'Shift pagi · 09.00–17.00';

        return view('kasir.dashboard', compact(
            'metrics',
            'recentTransactions',
            'totalMyTransactions',
            'openingCash',
            'estimatedDrawerCash',
            'lowStockAlerts',
            'shiftLabel'
        ));
    }

    private function cashierColumn(): string
    {
        foreach (['cashier_id', 'user_id'] as $col) {
            if (Schema::hasColumn('transactions', $col)) {
                return $col;
            }
        }

        return 'cashier_id';
    }

    private function amountColumn(): ?string
    {
        foreach (['total_amount', 'grand_total', 'total'] as $col) {
            if (Schema::hasColumn('transactions', $col)) {
                return $col;
            }
        }

        return null;
    }

    private function getLowStockAlerts(?int $outletId)
    {
        if (! Schema::hasTable('ingredients')) {
            return collect();
        }

        $stockCol = Schema::hasColumn('ingredients', 'stock')
            ? 'stock'
            : (Schema::hasColumn('ingredients', 'current_stock') ? 'current_stock' : null);

        if (! $stockCol) {
            return collect();
        }

        $minCol = Schema::hasColumn('ingredients', 'min_stock')
            ? 'min_stock'
            : (Schema::hasColumn('ingredients', 'minimum_stock') ? 'minimum_stock' : null);

        $query = DB::table('ingredients')
            ->when(
                Schema::hasColumn('ingredients', 'outlet_id') && $outletId,
                fn ($q) => $q->where('outlet_id', $outletId)
            );

        if ($minCol) {
            $query->whereColumn($stockCol, '<=', $minCol);
        } else {
            $query->where($stockCol, '<=', 10);
        }

        return $query->orderBy($stockCol)->limit(3)->get()->map(function ($row) use ($stockCol) {
            $unit = $row->unit ?? 'porsi';
            $qty  = (float) ($row->{$stockCol} ?? 0);

            return (object) [
                'name' => $row->name ?? 'Bahan baku',
                'qty'  => rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ','),
                'unit' => $unit,
            ];
        });
    }
}
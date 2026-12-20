<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user      = $request->user();
        $isKasir   = $user->role === 'kasir';
        $outletId  = $user->outlet_id;
        $search    = trim((string) $request->query('search', ''));
        $status    = $request->query('status', 'all');
        $cashierId = $isKasir ? (string) $user->id : (string) $request->query('cashier_id', '');
        $method    = (string) $request->query('method', '');
        $dateFrom  = (string) $request->query('date_from', now()->toDateString());
        $dateTo    = (string) $request->query('date_to', now()->toDateString());

        $cashiers     = collect();
        $methods      = collect();
        $transactions = collect();

        $summary = [
            'sales_today'     => 0.0,
            'paid_count'      => 0,
            'cancelled_count' => 0,
            'total_count'     => 0,
            'paid_rate'       => 100,
        ];

        if (Schema::hasTable('transactions')) {
            $cashierCol = $this->cashierColumn();
            $amountCol  = $this->amountColumn();

            $cashiers = DB::table('users')
                ->select('id', 'name')
                ->where('role', 'kasir')
                ->when($outletId && Schema::hasColumn('users', 'outlet_id'), fn ($q) => $q->where('outlet_id', $outletId))
                ->when($isKasir, fn ($q) => $q->where('id', $user->id))
                ->orderBy('name')
                ->get();

            if (Schema::hasColumn('transactions', 'payment_method')) {
                $methods = DB::table('transactions')
                    ->when($outletId && Schema::hasColumn('transactions', 'outlet_id'), fn ($q) => $q->where('outlet_id', $outletId))
                    ->when($isKasir && Schema::hasColumn('transactions', $cashierCol), fn ($q) => $q->where($cashierCol, $user->id))
                    ->whereNotNull('payment_method')
                    ->where('payment_method', '!=', '')
                    ->distinct()
                    ->orderBy('payment_method')
                    ->pluck('payment_method');
            }

            $baseFiltered = $this->buildFilteredQuery(
                $outletId,
                $search,
                $status,
                $cashierId,
                $method,
                $dateFrom,
                $dateTo,
                $cashierCol
            );

            $summary['total_count'] = (int) (clone $baseFiltered)->count();

            if (Schema::hasColumn('transactions', 'status')) {
                $paidQuery   = (clone $baseFiltered)->whereIn('t.status', ['paid', 'completed', 'settled', 'lunas']);
                $cancelQuery = (clone $baseFiltered)->whereIn('t.status', ['cancelled', 'canceled', 'void', 'dibatalkan']);

                $summary['paid_count']      = (int) (clone $paidQuery)->count();
                $summary['cancelled_count'] = (int) (clone $cancelQuery)->count();
                $summary['sales_today']     = $amountCol ? (float) (clone $paidQuery)->sum("t.{$amountCol}") : 0.0;

                $denom = $summary['paid_count'] + $summary['cancelled_count'];
                $summary['paid_rate'] = $denom > 0 ? (int) round(($summary['paid_count'] / $denom) * 100) : 100;
            } elseif ($amountCol) {
                $summary['sales_today'] = (float) (clone $baseFiltered)->sum("t.{$amountCol}");
                $summary['paid_count']  = $summary['total_count'];
            }

            $transactions = (clone $baseFiltered)
                ->select(['t.*', 'u.name as cashier_name'])
                ->orderByDesc('t.created_at')
                ->paginate(8)
                ->withQueryString();
        }

        $periodLabel = $this->formatPeriodLabel($dateFrom, $dateTo);
        $routePrefix = $isKasir ? 'kasir.transactions.' : 'owner.transactions.';

        return view('owner.transactions.index', compact(
            'transactions',
            'cashiers',
            'methods',
            'summary',
            'search',
            'status',
            'cashierId',
            'method',
            'dateFrom',
            'dateTo',
            'periodLabel',
            'routePrefix',
            'isKasir'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $user      = $request->user();
        $isKasir   = $user->role === 'kasir';
        $outletId  = $user->outlet_id;
        $search    = trim((string) $request->query('search', ''));
        $status    = $request->query('status', 'all');
        $cashierId = $isKasir ? (string) $user->id : (string) $request->query('cashier_id', '');
        $method    = (string) $request->query('method', '');
        $dateFrom  = (string) $request->query('date_from', now()->toDateString());
        $dateTo    = (string) $request->query('date_to', now()->toDateString());

        $filename = 'riwayat-transaksi-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($outletId, $search, $status, $cashierId, $method, $dateFrom, $dateTo) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID Transaksi', 'Tanggal & Waktu', 'Kasir', 'Metode', 'Total', 'Status']);

            if (Schema::hasTable('transactions')) {
                $cashierCol = $this->cashierColumn();
                $rows = $this->buildFilteredQuery(
                    $outletId,
                    $search,
                    $status,
                    $cashierId,
                    $method,
                    $dateFrom,
                    $dateTo,
                    $cashierCol
                )
                    ->select(['t.*', 'u.name as cashier_name'])
                    ->orderByDesc('t.created_at')
                    ->get();

                foreach ($rows as $tx) {
                    $code   = $tx->code ?? $tx->invoice_number ?? ('TRX-' . $tx->id);
                    $time   = ! empty($tx->created_at) ? Carbon::parse($tx->created_at)->format('Y-m-d H:i') : '';
                    $total  = (float) ($tx->total_amount ?? $tx->grand_total ?? $tx->total ?? 0);
                    $method = $tx->payment_method ?? '-';
                    $st     = $tx->status ?? '-';

                    fputcsv($out, [$code, $time, $tx->cashier_name ?? '-', $method, $total, $st]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function show(Request $request, int $transactionId): View
    {
        $user     = $request->user();
        $isKasir  = $user->role === 'kasir';
        $outletId = $user->outlet_id;

        abort_unless(Schema::hasTable('transactions'), 404);

        $cashierCol = $this->cashierColumn();

        $txQuery = DB::table('transactions as t')
            ->leftJoin('users as u', 'u.id', '=', "t.{$cashierCol}")
            ->leftJoin('outlets as o', 'o.id', '=', 't.outlet_id')
            ->select([
                't.*',
                'u.name as cashier_name',
                'o.name as outlet_name',
                'o.branch as outlet_branch',
            ])
            ->where('t.id', $transactionId);

        if (Schema::hasColumn('transactions', 'outlet_id') && $outletId) {
            $txQuery->where('t.outlet_id', $outletId);
        }

        if ($isKasir && Schema::hasColumn('transactions', $cashierCol)) {
            $txQuery->where("t.{$cashierCol}", $user->id);
        }

        $transaction = $txQuery->first();
        abort_unless($transaction, 404);

        $items      = $this->getItems($transaction->id);
        $activities = $this->buildActivities($transaction, $items);

        $totalMenus  = $items->count();
        $totalQty    = (int) $items->sum('qty');
        $routePrefix = $isKasir ? 'kasir.transactions.' : 'owner.transactions.';

        return view('owner.transactions.show', compact(
            'transaction',
            'items',
            'activities',
            'totalMenus',
            'totalQty',
            'routePrefix',
            'isKasir'
        ));
    }

    private function buildFilteredQuery(
        ?int $outletId,
        string $search,
        string $status,
        string $cashierId,
        string $method,
        string $dateFrom,
        string $dateTo,
        string $cashierCol
    ) {
        $query = DB::table('transactions as t')
            ->leftJoin('users as u', 'u.id', '=', "t.{$cashierCol}");

        if (Schema::hasColumn('transactions', 'outlet_id') && $outletId) {
            $query->where('t.outlet_id', $outletId);
        }

        if ($dateFrom !== '' && Schema::hasColumn('transactions', 'created_at')) {
            $query->whereDate('t.created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '' && Schema::hasColumn('transactions', 'created_at')) {
            $query->whereDate('t.created_at', '<=', $dateTo);
        }

        if ($cashierId !== '' && Schema::hasColumn('transactions', $cashierCol)) {
            $query->where("t.{$cashierCol}", (int) $cashierId);
        }

        if ($method !== '' && Schema::hasColumn('transactions', 'payment_method')) {
            $query->where('t.payment_method', $method);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                if (Schema::hasColumn('transactions', 'code')) {
                    $sub->orWhere('t.code', 'like', "%{$search}%");
                }
                if (Schema::hasColumn('transactions', 'invoice_number')) {
                    $sub->orWhere('t.invoice_number', 'like', "%{$search}%");
                }
                $sub->orWhere('u.name', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all' && Schema::hasColumn('transactions', 'status')) {
            if ($status === 'paid') {
                $query->whereIn('t.status', ['paid', 'completed', 'settled', 'lunas']);
            } elseif ($status === 'cancelled') {
                $query->whereIn('t.status', ['cancelled', 'canceled', 'void', 'dibatalkan']);
            } else {
                $query->where('t.status', $status);
            }
        }

        return $query;
    }

    private function cashierColumn(): string
    {
        if (Schema::hasColumn('transactions', 'cashier_id')) {
            return 'cashier_id';
        }
        if (Schema::hasColumn('transactions', 'user_id')) {
            return 'user_id';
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

    private function formatPeriodLabel(string $dateFrom, string $dateTo): string
    {
        try {
            $from = Carbon::parse($dateFrom);
            $to   = Carbon::parse($dateTo);

            if ($from->isSameDay($to)) {
                return $from->translatedFormat('l, d F Y');
            }

            return $from->translatedFormat('d M Y') . ' – ' . $to->translatedFormat('d M Y');
        } catch (\Throwable) {
            return now()->translatedFormat('l, d F Y');
        }
    }

    private function getItems(int $transactionId)
    {
        $table = Schema::hasTable('transaction_items')
            ? 'transaction_items'
            : (Schema::hasTable('order_items') ? 'order_items' : null);

        if (! $table) {
            return collect();
        }

        $txFk         = Schema::hasColumn($table, 'transaction_id') ? 'transaction_id' : 'order_id';
        $hasMenuTable = Schema::hasTable('menus');

        $query = DB::table($table . ' as ti')
            ->when($hasMenuTable && Schema::hasColumn($table, 'menu_id'), function ($q) {
                $q->leftJoin('menus as m', 'm.id', '=', 'ti.menu_id')
                    ->addSelect('m.name as menu_name');
            })
            ->addSelect('ti.*')
            ->where('ti.' . $txFk, $transactionId);

        return $query->get()->map(function ($row) {
            $qty   = (int) ($row->qty ?? $row->quantity ?? 1);
            $price = (float) ($row->price ?? $row->unit_price ?? 0);
            $sub   = (float) ($row->subtotal ?? ($qty * $price));
            $name  = $row->menu_name ?? $row->name ?? 'Menu';

            return (object) [
                'name'     => $name,
                'price'    => $price,
                'qty'      => $qty,
                'subtotal' => $sub,
            ];
        });
    }

    private function buildActivities(object $tx, $items): array
    {
        $created = ! empty($tx->created_at) ? Carbon::parse($tx->created_at) : now();
        $paidAt  = ! empty($tx->paid_at) ? Carbon::parse($tx->paid_at) : $created->copy()->addMinutes(4);
        $cashier = $tx->cashier_name ?? 'Kasir';
        $qty     = (int) $items->sum('qty');
        $method  = strtolower((string) ($tx->payment_method ?? 'tunai'));

        return [
            [
                'time'  => $created->format('H.i'),
                'title' => 'Pesanan dibuat',
                'desc'  => "{$cashier} menambahkan {$qty} item.",
            ],
            [
                'time'  => $paidAt->format('H.i'),
                'title' => 'Pembayaran dikonfirmasi',
                'desc'  => ucfirst($method) . ' diterima, transaksi lunas.',
            ],
            [
                'time'  => $paidAt->format('H.i'),
                'title' => 'Stok diperbarui',
                'desc'  => 'Bahan baku terpotong otomatis.',
            ],
        ];
    }
}
@php
    $user         = auth()->user();
    $isKasirView  = ($isKasir ?? false) || $user?->role === 'kasir';
    $layoutName   = $isKasirView ? 'layouts.kasir' : 'layouts.app';
    $routePrefix  = $routePrefix ?? ($isKasirView ? 'kasir.transactions.' : 'owner.transactions.');
    $exportRoute  = $routePrefix . 'export';
    $canExport    = \Illuminate\Support\Facades\Route::has($exportRoute);
@endphp

@extends($layoutName)

@section('title', 'Riwayat Transaksi')

@section('content')
@php
    $outlet = $user->outlet;
    $outletBranch = $outlet?->branch ?? $outlet?->name ?? 'Outlet';
    $exportParams = array_filter([
        'search'     => $search,
        'status'     => $status !== 'all' ? $status : null,
        'cashier_id' => $cashierId,
        'method'     => $method,
        'date_from'  => $dateFrom,
        'date_to'    => $dateTo,
    ]);
@endphp

<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Transaksi</h1>
            <p class="mt-1 text-sm text-slate-500">Telusuri setiap pesanan dan status pembayaran pelanggan.</p>
        </div>

        @if ($canExport)
            <a href="{{ route($exportRoute, $exportParams) }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                <i data-lucide="download" class="h-4 w-4"></i>
                Ekspor transaksi
            </a>
        @endif
    </div>

    {{-- 3 KARTU RINGKASAN --}}
    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Penjualan hari ini</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="wallet" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">Rp{{ number_format($summary['sales_today'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-emerald-600">{{ $summary['paid_count'] }} transaksi lunas</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Transaksi lunas</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="circle-check" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ $summary['paid_count'] }}</p>
            <p class="mt-1 text-xs text-emerald-600">{{ $summary['paid_rate'] }}% pembayaran terkonfirmasi</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Transaksi dibatalkan</span>
                <span class="rounded-lg bg-amber-50 p-2 text-amber-600"><i data-lucide="circle-x" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ $summary['cancelled_count'] }}</p>
            <p class="mt-1 text-xs text-amber-600">Tidak termasuk omzet penjualan</p>
        </div>
    </div>

    {{-- DAFTAR TRANSAKSI --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar transaksi</h2>
                <p class="text-xs text-slate-500">{{ $periodLabel }}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                {{ $summary['total_count'] }} transaksi
            </span>
        </div>

        <form method="GET" action="{{ route($routePrefix . 'index') }}" class="space-y-4">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="grid gap-3 md:grid-cols-12">
                <div class="relative md:col-span-5">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari ID transaksi atau nama kasir..."
                           class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-4 text-sm focus:border-brand-700 focus:outline-none">
                </div>

                <div class="flex items-center gap-2 md:col-span-3">
                    <input type="date" name="date_from" value="{{ $dateFrom }}" onchange="this.form.submit()"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs text-slate-700 focus:border-brand-700 focus:outline-none">
                    <input type="date" name="date_to" value="{{ $dateTo }}" onchange="this.form.submit()"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs text-slate-700 focus:border-brand-700 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <select name="cashier_id" onchange="this.form.submit()" @disabled($isKasirView)
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 focus:border-brand-700 focus:outline-none disabled:bg-slate-50">
                        @if (! $isKasirView)
                            <option value="">Semua kasir</option>
                        @endif
                        @foreach ($cashiers as $c)
                            <option value="{{ $c->id }}" @selected($cashierId === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="method" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 focus:border-brand-700 focus:outline-none">
                        <option value="">Semua metode</option>
                        @foreach ($methods as $m)
                            <option value="{{ $m }}" @selected($method === $m)>{{ ucfirst($m) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- TAB STATUS --}}
            <div class="flex flex-wrap gap-2">
                @php
                    $tabs = [
                        'all'       => 'Semua status',
                        'paid'      => 'Lunas (' . $summary['paid_count'] . ')',
                        'cancelled' => 'Dibatalkan (' . $summary['cancelled_count'] . ')',
                    ];
                @endphp
                @foreach ($tabs as $key => $label)
                    <button type="submit" name="status" value="{{ $key }}"
                            class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-brand-700 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </form>

        {{-- TABEL --}}
        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-y border-slate-100 bg-slate-50/70 text-xs font-medium text-slate-500">
                        <th class="px-4 py-3">ID transaksi</th>
                        <th class="px-4 py-3">Tanggal & waktu</th>
                        <th class="px-4 py-3">Kasir</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $tx)
                        @php
                            $code      = $tx->code ?? $tx->invoice_number ?? ('TRX-' . $tx->id);
                            $total     = (float) ($tx->total_amount ?? $tx->grand_total ?? $tx->total ?? 0);
                            $rawStatus = strtolower((string) ($tx->status ?? 'paid'));
                            $isPaid    = in_array($rawStatus, ['paid', 'completed', 'settled', 'lunas'], true);
                            $isCancel  = in_array($rawStatus, ['cancelled', 'canceled', 'void', 'dibatalkan'], true);
                            $methodVal = $isCancel ? '—' : ucfirst((string) ($tx->payment_method ?? 'Tunai'));
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-medium text-slate-700">{{ $code }}</td>
                            <td class="px-4 py-3.5 text-slate-500">
                                {{ ! empty($tx->created_at) ? \Carbon\Carbon::parse($tx->created_at)->translatedFormat('d M · H.i') : '—' }}
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $tx->cashier_name ?? '—' }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $methodVal }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900">Rp{{ number_format($total, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5">
                                @if ($isPaid)
                                    <span class="font-medium text-emerald-600">Lunas</span>
                                @elseif ($isCancel)
                                    <span class="text-slate-400">Dibatalkan</span>
                                @else
                                    <span class="font-medium text-amber-600">{{ ucfirst($rawStatus) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route($routePrefix . 'show', $tx->id) }}"
                                   class="font-semibold text-brand-700 hover:underline">Lihat detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada transaksi yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
            <span>
                @if (method_exists($transactions, 'total') && $transactions->total() > 0)
                    Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari {{ $transactions->total() }} transaksi
                @else
                    Menampilkan 0 transaksi
                @endif
            </span>
            @if (method_exists($transactions, 'links'))
                <div>{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>

    <p class="text-xs text-slate-400">
        Nilai penjualan hanya menghitung transaksi berstatus lunas. Transaksi yang dibatalkan tetap tercatat untuk audit.
    </p>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs text-slate-400">
        <span>© 2026 SEPARMAN · Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletBranch }}, Bandung</span>
    </div>
</div>
@endsection
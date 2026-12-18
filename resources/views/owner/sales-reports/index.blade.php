@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
@php
    $outletInfo = auth()->user()->outlet;
    $fmtRp = fn (int|float $n) => 'Rp' . number_format($n, 0, ',', '.');
    $periodLabel = $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y');
    $daySpan = count($dailyRows);

    $pColors = [
        'tunai'    => 'bg-brand-700',
        'qris'     => 'bg-brand-300',
        'transfer' => 'bg-brand-100',
    ];
@endphp

<div>
    {{-- Header & Tombol Aksi --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">Laporan Penjualan</h1>
            <p class="mt-1.5 text-slate-500">Kenali performa penjualan dan arah pertumbuhan usaha.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="button" onclick="window.print()"
                    class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="download" class="h-4 w-4"></i> Unduh PDF
            </button>
            <a href="{{ route('owner.sales-reports.export', request()->query()) }}"
               class="inline-flex h-11 items-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white transition hover:bg-brand-800">
                <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Ekspor Excel
            </a>
        </div>
    </div>

    {{-- Bar Filter --}}
    <form method="GET" action="{{ route('owner.sales-reports.index') }}"
          class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <div class="grid gap-3 md:grid-cols-12">
            <div class="grid grid-cols-2 gap-2.5 md:col-span-5">
                <div class="relative">
                    <input type="date" name="start_date" value="{{ $startDate->toDateString() }}"
                           class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
                <div class="relative">
                    <input type="date" name="end_date" value="{{ $endDate->toDateString() }}"
                           class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
            </div>

            <div class="md:col-span-3">
                <select name="cashier_id"
                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700 outline-none focus:border-brand-700">
                    <option value="">Semua kasir</option>
                    @foreach ($cashiers as $cashier)
                        <option value="{{ $cashier->id }}" @selected((int) $cashierId === (int) $cashier->id)>
                            {{ $cashier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <select name="payment_method"
                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700 outline-none focus:border-brand-700">
                    <option value="">Semua metode</option>
                    @foreach ($paymentOptions as $val => $label)
                        <option value="{{ $val }}" @selected($paymentMethod === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 text-sm font-semibold text-white transition hover:bg-brand-800">
                    <i data-lucide="sliders-horizontal" class="h-4 w-4"></i> Tampilkan laporan
                </button>
            </div>
        </div>
    </form>

    {{-- 4 Kartu Statistik Utama --}}
    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-600">Total omzet</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-slate-900">{{ $fmtRp($omzet) }}</p>
            <p class="mt-2 text-xs font-medium {{ $omzetClass }}">{{ $omzetNote }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-600">Transaksi lunas</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                    <i data-lucide="file-text" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-slate-900">{{ number_format($trxCount, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs font-medium {{ $countClass }}">{{ $countNote }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-600">Estimasi laba</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                    <i data-lucide="trending-up" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-slate-900">{{ $fmtRp($laba) }}</p>
            <p class="mt-2 text-xs font-medium text-emerald-700">Margin estimasi {{ $margin }}%</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-600">Rata-rata transaksi</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                    <i data-lucide="receipt" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-slate-900">{{ $fmtRp($avgTrx) }}</p>
            <p class="mt-2 text-xs text-slate-500">Omzet &divide; transaksi lunas</p>
        </div>
    </div>

    {{-- Tren Omzet Harian & Metode Pembayaran --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        {{-- Tren Omzet Harian --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-8">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Tren omzet harian</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $periodLabel }} &middot; Periode terpilih</p>
                </div>
                <span class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                    {{ $periodLabel }}
                </span>
            </div>

            <div class="mt-4">
                <p class="text-3xl font-bold text-slate-900">{{ $fmtRp($omzet) }}</p>
                <p class="mt-1 text-xs font-medium {{ $omzetClass }}">{{ $omzetNote }}</p>
            </div>

            <div class="mt-6 flex gap-4">
                <div class="flex h-52 flex-col justify-between pb-6 text-right text-xs text-slate-400">
                    @foreach ($ticks as $tick)
                        <span>{{ $tick }}</span>
                    @endforeach
                </div>

                <div class="flex min-w-0 flex-1 flex-col">
                    <div class="flex h-48 items-end gap-2 border-b border-slate-100 px-1">
                        @foreach ($dailyRows as $idx => $row)
                            @php
                                $pctHeight = $axisMax > 0 ? min(100, round(($row['omzet'] / $axisMax) * 100)) : 0;
                                $isLast    = $idx === count($dailyRows) - 1;
                                $barColor  = $isLast ? 'bg-brand-700' : 'bg-brand-100/90 hover:bg-brand-200';
                            @endphp
                            <div class="group relative flex h-full flex-1 flex-col justify-end">
                                <div class="pointer-events-none absolute -top-8 left-1/2 z-10 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block">
                                    {{ $fmtRp($row['omzet']) }}
                                </div>
                                <div style="height: {{ $pctHeight }}%"
                                     class="w-full rounded-t-lg transition-all {{ $barColor }}"></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-2.5 flex gap-2 px-1 text-center text-xs text-slate-400">
                        @foreach ($dailyRows as $row)
                            <span class="flex-1 truncate">{{ $row['short_day'] }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Metode Pembayaran --}}
        <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Metode pembayaran</h2>
                <p class="mt-0.5 text-xs text-slate-400">Berdasarkan nilai penjualan</p>

                <div class="mt-5 flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                    @foreach ($payments as $pm)
                        @if ($pm['percent'] > 0)
                            <div style="width: {{ $pm['percent'] }}%"
                                 class="h-full {{ $pColors[$pm['key']] ?? 'bg-brand-700' }}"></div>
                        @endif
                    @endforeach
                </div>

                <div class="mt-6 space-y-5">
                    @foreach ($payments as $pm)
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $pm['label'] }}</p>
                                <p class="text-xs text-slate-400">{{ $pm['percent'] }}% dari omzet</p>
                            </div>
                            <p class="text-sm font-bold text-slate-900">{{ $fmtRp($pm['amount']) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="mt-8 border-t border-slate-100 pt-4 text-xs text-slate-400">
                Hanya transaksi lunas yang disertakan.
            </p>
        </div>
    </div>

    {{-- Rincian Penjualan Harian --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-lg font-semibold text-slate-900">Rincian penjualan harian</h2>
            <span class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                {{ $daySpan }} hari
            </span>
        </div>

        <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Tanggal</th>
                        <th class="px-4 py-3.5">Transaksi</th>
                        <th class="px-4 py-3.5">Omzet</th>
                        <th class="px-4 py-3.5">Estimasi HPP</th>
                        <th class="px-4 py-3.5">Estimasi laba</th>
                        <th class="px-4 py-3.5 text-right">Margin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($dailyRows as $row)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3.5 text-slate-700">{{ $row['date_label'] }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ number_format($row['count'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $fmtRp($row['omzet']) }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $fmtRp($row['hpp']) }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $fmtRp($row['laba']) }}</td>
                            <td class="px-4 py-3.5 text-right text-slate-600">{{ $row['margin'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-brand-100 bg-brand-50/70 text-xs font-bold text-brand-800">
                        <td colspan="3" class="px-4 py-3.5 tracking-wide">
                            TOTAL PERIODE &middot; {{ number_format($trxCount, 0, ',', '.') }} TRANSAKSI
                        </td>
                        <td colspan="3" class="px-4 py-3.5 text-right">
                            Omzet {{ $fmtRp($omzet) }} &middot; Laba {{ $fmtRp($laba) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Catatan Estimasi & Footer --}}
    <p class="mt-5 text-xs text-slate-400">
        Estimasi laba = omzet &minus; estimasi HPP bahan yang terjual. Belum termasuk sewa, gaji, dan biaya operasional lainnya.
    </p>

    <div class="mt-6 flex flex-wrap justify-between gap-2 text-xs text-slate-400">
        <span>&copy; {{ date('Y') }} SEPARMAN &middot; Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletInfo?->branch ? 'Cabang ' . $outletInfo->branch . ', ' . $outletInfo->city : 'SEPARMAN' }}</span>
    </div>
</div>
@endsection
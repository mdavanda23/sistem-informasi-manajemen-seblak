@extends('layouts.kasir')

@section('title', 'Dashboard Kasir')

@section('content')
@php
    $user         = auth()->user();
    $outlet       = $user->outlet;
    $outletBranch = $outlet?->branch ?? $outlet?->name ?? 'Cabang Dipatiukur';
    $firstName    = \Illuminate\Support\Str::of($user->name)->before(' ');
@endphp

<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Selamat bertugas, {{ $firstName }}!</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ now()->translatedFormat('l, d F Y') }} · {{ $outletBranch }}
            </p>
        </div>

        <span class="rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
            {{ $shiftLabel }}
        </span>
    </div>

    {{-- BANNER CTA --}}
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-brand-700 px-6 py-5 text-white">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/15">
                <i data-lucide="shopping-cart" class="h-6 w-6"></i>
            </span>
            <div>
                <p class="text-base font-bold">Siap melayani pesanan berikutnya?</p>
                <p class="text-sm text-white/80">Pilih topping favorit pelanggan dan selesaikan transaksi dengan mudah.</p>
            </div>
        </div>

        <a href="{{ \Illuminate\Support\Facades\Route::has('kasir.pos.index') ? route('kasir.pos.index') : '#' }}"
           class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Transaksi Baru
        </a>
    </div>

    {{-- 4 KARTU METRIK --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Transaksi saya hari ini</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="receipt-text" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ $metrics['tx_count'] }}</p>
            <p class="mt-1 text-xs text-emerald-600">
                {{ $metrics['tx_count'] > 0 && $metrics['paid_count'] === $metrics['tx_count'] ? 'Semua transaksi telah lunas' : $metrics['paid_count'] . ' transaksi lunas' }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Penjualan saya</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="wallet" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">Rp{{ number_format($metrics['sales_total'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-emerald-600">
                Rata-rata Rp{{ number_format($metrics['avg_order'], 0, ',', '.') }} / transaksi
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Pembayaran tunai</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="banknote" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">Rp{{ number_format($metrics['cash_total'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-emerald-600">{{ $metrics['cash_count'] }} transaksi tunai</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Pembayaran nontunai</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="qr-code" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">Rp{{ number_format($metrics['non_cash'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $metrics['non_cash_cnt'] }} transaksi QRIS & transfer</p>
        </div>
    </div>

    {{-- GRID KONTEN UTAMA --}}
    <div class="grid gap-6 xl:grid-cols-12">
        {{-- TRANSAKSI TERAKHIR SAYA --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 xl:col-span-8">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Transaksi terakhir saya</h2>
                    <p class="text-xs text-slate-400">{{ now()->translatedFormat('d F Y') }}</p>
                </div>
                <a href="#" class="text-xs font-semibold text-brand-700 hover:underline">Riwayat lengkap →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80 text-xs font-medium text-slate-500">
                            <th class="px-4 py-3">ID transaksi</th>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentTransactions as $tx)
                            @php
                                $code      = $tx->code ?? $tx->invoice_number ?? ('TRX-' . $tx->id);
                                $total     = (float) ($tx->total_amount ?? $tx->grand_total ?? $tx->total ?? 0);
                                $rawStatus = strtolower((string) ($tx->status ?? 'paid'));
                                $isPaid    = in_array($rawStatus, ['paid', 'completed', 'settled', 'lunas'], true);
                                $isCancel  = in_array($rawStatus, ['cancelled', 'canceled', 'void', 'dibatalkan'], true);
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3.5 font-medium text-slate-700">{{ $code }}</td>
                                <td class="px-4 py-3.5 text-slate-500">
                                    {{ ! empty($tx->created_at) ? \Carbon\Carbon::parse($tx->created_at)->format('H.i') : '—' }}
                                </td>
                                <td class="px-4 py-3.5 capitalize text-slate-600">{{ $tx->payment_method ?? 'Tunai' }}</td>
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
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada transaksi tercatat hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p class="mt-4 text-xs text-slate-400">
                {{ $recentTransactions->count() }} transaksi terbaru dari {{ $totalMyTransactions }} transaksi saya
            </p>
        </div>

        {{-- KOLOM KANAN: KAS SHIFT + ALERT STOK --}}
        <div class="space-y-6 xl:col-span-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Kas shift saya</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Modal kas awal</dt>
                        <dd class="font-medium text-slate-900">Rp{{ number_format($openingCash, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Penerimaan tunai</dt>
                        <dd class="font-medium text-slate-900">Rp{{ number_format($metrics['cash_total'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between border-t border-slate-100 pt-4">
                        <dt class="font-semibold text-slate-900">Estimasi kas laci</dt>
                        <dd class="text-xl font-bold text-brand-700">Rp{{ number_format($estimatedDrawerCash, 0, ',', '.') }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-slate-400">Pastikan kas fisik sesuai saat pergantian shift.</p>
            </div>

            @foreach ($lowStockAlerts as $alert)
                <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i>
                        <div>
                            <p class="text-sm font-semibold text-amber-950">
                                {{ $alert->name }} tinggal {{ $alert->qty }} {{ $alert->unit }}
                            </p>
                            <p class="mt-0.5 text-xs text-amber-800/80">
                                Stok terbatas. Konfirmasi ketersediaan sebelum menambah pesanan pelanggan.
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- PANDUAN SINGKAT KASIR --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-sm font-semibold text-slate-900">Panduan singkat kasir</h2>
        <div class="mt-4 grid gap-6 sm:grid-cols-3">
            <div class="flex items-start gap-3">
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="utensils" class="h-4 w-4"></i></span>
                <div>
                    <p class="text-sm font-semibold text-slate-900">Pilih menu</p>
                    <p class="text-xs text-slate-500">Tambahkan menu sesuai pesanan.</p>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="list-checks" class="h-4 w-4"></i></span>
                <div>
                    <p class="text-sm font-semibold text-slate-900">Periksa keranjang</p>
                    <p class="text-xs text-slate-500">Pastikan jumlah & catatan benar.</p>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="wallet" class="h-4 w-4"></i></span>
                <div>
                    <p class="text-sm font-semibold text-slate-900">Terima pembayaran</p>
                    <p class="text-xs text-slate-500">Konfirmasi sebelum cetak struk.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- FOOTER --}}
    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs text-slate-400">
        <span>© 2026 SEPARMAN · Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletBranch }}, Bandung</span>
    </div>
</div>
@endsection
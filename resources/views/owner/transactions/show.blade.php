@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
@php
    $code       = $transaction->code ?? $transaction->invoice_number ?? ('TRX-' . $transaction->id);
    $created    = ! empty($transaction->created_at) ? \Carbon\Carbon::parse($transaction->created_at) : now();
    $paidAt     = ! empty($transaction->paid_at) ? \Carbon\Carbon::parse($transaction->paid_at) : $created;
    $statusRaw  = strtolower((string) ($transaction->status ?? 'paid'));
    $isPaid     = in_array($statusRaw, ['paid', 'completed', 'settled', 'lunas'], true);
    $isCancel   = in_array($statusRaw, ['cancelled', 'canceled', 'void', 'dibatalkan'], true);
    $orderType  = $transaction->order_type ?? 'Makan di tempat';
    $method     = ucfirst((string) ($transaction->payment_method ?? 'Tunai'));
    $subtotal   = (float) ($transaction->subtotal ?? $transaction->total_amount ?? $transaction->total ?? 0);
    $discount   = (float) ($transaction->discount ?? 0);
    $total      = (float) ($transaction->total_amount ?? $transaction->grand_total ?? $transaction->total ?? max(0, $subtotal - $discount));
    $cashGiven  = (float) ($transaction->cash_received ?? $transaction->paid_amount ?? $total);
    $change     = max(0, $cashGiven - $total);
    $note       = $transaction->note ?? $transaction->notes ?? null;
    $outletName = $transaction->outlet_branch ?? $transaction->outlet_name ?? (auth()->user()->outlet?->branch ?? 'Outlet');
@endphp

<style>
    @media print {
        aside, header, .print\:hidden { display: none !important; }
        main { padding: 0 !important; }
        body { background: #fff !important; }
    }
</style>

<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Detail Transaksi</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $code }} · {{ $created->translatedFormat('l, d F Y') }}
            </p>
            <a href="{{ route('owner.transactions.index') }}"
               class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:underline print:hidden">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Kembali ke Riwayat Transaksi
            </a>
        </div>

        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 print:hidden">
            <i data-lucide="printer" class="h-4 w-4"></i>
            Cetak ulang struk
        </button>
    </div>

    {{-- BANNER STATUS --}}
    @if ($isPaid)
        <div class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50/80 px-5 py-4">
            <div class="flex items-center gap-3.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-full border border-emerald-300 bg-white text-emerald-600">
                    <i data-lucide="check" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-sm font-semibold text-emerald-900">Pembayaran telah diterima</p>
                    <p class="text-xs text-emerald-700">
                        Transaksi lunas pada {{ $paidAt->translatedFormat('d F Y') }}, pukul {{ $paidAt->format('H.i') }}.
                    </p>
                </div>
            </div>
            <span class="text-xs font-semibold text-emerald-700">Lunas</span>
        </div>
    @elseif ($isCancel)
        <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-100/80 px-5 py-4">
            <div class="flex items-center gap-3.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-300 bg-white text-slate-600">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-sm font-semibold text-slate-900">Transaksi dibatalkan</p>
                    <p class="text-xs text-slate-600">Tidak dihitung sebagai omzet penjualan, tetap tercatat untuk audit.</p>
                </div>
            </div>
            <span class="text-xs font-semibold text-slate-600">Dibatalkan</span>
        </div>
    @else
        <div class="flex items-center justify-between rounded-2xl border border-amber-200 bg-amber-50/80 px-5 py-4">
            <div class="flex items-center gap-3.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-full border border-amber-300 bg-white text-amber-600">
                    <i data-lucide="clock" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-sm font-semibold text-amber-900">Menunggu konfirmasi pembayaran</p>
                    <p class="text-xs text-amber-700">Status transaksi saat ini: {{ ucfirst($statusRaw) }}.</p>
                </div>
            </div>
            <span class="text-xs font-semibold text-amber-700">{{ ucfirst($statusRaw) }}</span>
        </div>
    @endif

    {{-- GRID 2 KOLOM --}}
    <div class="grid gap-6 xl:grid-cols-12">
        {{-- KIRI: INFORMASI + MENU --}}
        <div class="space-y-6 xl:col-span-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Informasi transaksi</h2>
                <dl class="mt-5 grid gap-y-4 text-sm sm:grid-cols-2 sm:gap-x-8">
                    <div class="flex items-center justify-between sm:justify-start sm:gap-6">
                        <dt class="w-32 text-slate-400">Nomor transaksi</dt>
                        <dd class="font-semibold text-slate-900">{{ $code }}</dd>
                    </div>
                    <div class="flex items-center justify-between sm:justify-start sm:gap-6">
                        <dt class="w-32 text-slate-400">Jenis pesanan</dt>
                        <dd class="font-semibold text-slate-900">{{ $orderType }}</dd>
                    </div>
                    <div class="flex items-center justify-between sm:justify-start sm:gap-6">
                        <dt class="w-32 text-slate-400">Kasir</dt>
                        <dd class="font-semibold text-slate-900">{{ $transaction->cashier_name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between sm:justify-start sm:gap-6">
                        <dt class="w-32 text-slate-400">Outlet</dt>
                        <dd class="font-semibold text-slate-900">{{ $outletName }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Menu yang dipesan</h2>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                        {{ $totalMenus }} menu · {{ $totalQty }} item
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/80 text-xs font-medium text-slate-500">
                                <th class="px-4 py-3">Nama menu</th>
                                <th class="px-4 py-3">Harga satuan</th>
                                <th class="px-4 py-3">Jumlah</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($items as $item)
                                <tr>
                                    <td class="px-4 py-3.5 text-slate-900">{{ $item->name }}</td>
                                    <td class="px-4 py-3.5 font-medium text-slate-900">Rp{{ number_format($item->price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3.5 text-slate-600">{{ $item->qty }}</td>
                                    <td class="px-4 py-3.5 text-right font-semibold text-slate-900">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-400">Detail item belum tersedia.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($note)
                    <div class="mt-4 flex items-center gap-2.5 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
                        <i data-lucide="square-pen" class="h-4 w-4 text-slate-400"></i>
                        <span>{{ $note }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- KANAN: RINCIAN PEMBAYARAN + AKTIVITAS --}}
        <div class="space-y-6 xl:col-span-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Rincian pembayaran</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Metode</dt>
                        <dd class="font-medium text-slate-900">{{ $isCancel ? '—' : $method }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Subtotal</dt>
                        <dd class="font-medium text-slate-900">Rp{{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Diskon</dt>
                        <dd class="font-medium text-slate-900">Rp{{ number_format($discount, 0, ',', '.') }}</dd>
                    </div>

                    <div class="flex items-baseline justify-between border-y border-slate-100 py-4">
                        <dt class="text-base font-semibold text-slate-900">Total</dt>
                        <dd class="text-2xl font-bold text-brand-700">Rp{{ number_format($total, 0, ',', '.') }}</dd>
                    </div>

                    <div class="flex justify-between pt-1">
                        <dt class="text-slate-400">Uang diterima</dt>
                        <dd class="font-medium text-slate-900">Rp{{ number_format($cashGiven, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Kembalian</dt>
                        <dd class="font-medium text-slate-900">Rp{{ number_format($change, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Aktivitas transaksi</h2>
                <div class="mt-4 space-y-4 text-sm">
                    @foreach ($activities as $act)
                        <div class="flex gap-3">
                            <span class="w-11 shrink-0 text-xs text-slate-400">{{ $act['time'] }}</span>
                            <div>
                                <p class="font-semibold text-slate-900">{{ $act['title'] }}</p>
                                <p class="text-xs text-slate-500">{{ $act['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- FOOTER --}}
    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <span>© 2026 SEPARMAN · Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletName }}, Bandung</span>
    </div>
</div>
@endsection
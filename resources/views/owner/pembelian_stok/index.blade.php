@extends('layouts.app')

@section('title', 'Pembelian Stok')

@section('content')
@php
    $outletInfo = auth()->user()->outlet;

    $statusColors = [
        'draft'              => 'bg-slate-100 text-slate-600',
        'pending'            => 'bg-amber-100 text-amber-700',
        'partially_received' => 'bg-blue-100 text-blue-700',
        'received'           => 'bg-emerald-100 text-emerald-700',
        'cancelled'          => 'bg-red-100 text-red-700',
    ];
@endphp

<div x-data="pembelianPage()" @keydown.escape.window="closeModals()">

    {{-- Judul --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">Pembelian Stok</h1>
            <p class="mt-2 text-slate-500">Catat pembelian dan pantau penerimaan bahan baku dalam satu tempat.</p>
        </div>
        <a href="{{ route('owner.pembelian_stok.create') }}"
           class="flex h-[54px] shrink-0 items-center gap-2 rounded-xl bg-brand-700 px-6 font-semibold text-white transition hover:bg-brand-800">
            <i data-lucide="plus" class="h-5 w-5"></i> Catat Pembelian
        </a>
    </div>

    {{-- Notifikasi --}}
    @if (session('success'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
             class="mt-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <i data-lucide="circle-check" class="h-5 w-5"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
             class="mt-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <i data-lucide="circle-alert" class="h-5 w-5"></i> {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
             class="mt-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <i data-lucide="circle-alert" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Statistik --}}
    <div class="mt-8 grid grid-cols-1 gap-6 rounded-2xl border border-slate-200 bg-white px-8 py-7 md:grid-cols-3">
        <div class="flex items-baseline gap-4">
            <span class="text-3xl font-bold text-brand-700 md:text-4xl">{{ \App\Models\Purchase::rupiah($stats['month_total']) }}</span>
            <span class="text-slate-500">Total pembelian</span>
        </div>
        <div class="flex items-baseline gap-4">
            <span class="text-4xl font-bold text-brand-700">{{ $stats['month_count'] }}</span>
            <span class="text-slate-500">Transaksi bulan ini</span>
        </div>
        <div class="flex items-baseline gap-4">
            <span class="text-4xl font-bold text-amber-700">{{ $stats['waiting_count'] }}</span>
            <span class="text-slate-500">Menunggu penerimaan</span>
        </div>
    </div>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('owner.pembelian_stok.index') }}" class="mt-6 flex flex-wrap gap-4">
        <div class="relative min-w-[220px] flex-1">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i data-lucide="calendar-days" class="h-5 w-5"></i></span>
            <input type="month" name="month" value="{{ $month->format('Y-m') }}"
                   class="h-[54px] w-full rounded-xl border border-slate-200 bg-white pl-12 pr-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
        </div>

        <div class="relative min-w-[260px] flex-1">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i data-lucide="search" class="h-5 w-5"></i></span>
            <input type="search" name="q" value="{{ $search }}" placeholder="Nomor atau supplier..."
                   class="h-[54px] w-full rounded-xl border border-slate-200 bg-white pl-12 pr-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
        </div>

        <select name="status" onchange="this.form.submit()"
                class="h-[54px] w-full rounded-xl border border-slate-200 bg-white px-4 text-slate-600 outline-none focus:border-brand-700 sm:w-[240px]">
            <option value="">Semua status</option>
            @foreach ($statusOptions as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit"
                class="flex h-[54px] items-center gap-2 rounded-xl bg-brand-700 px-6 font-semibold text-white transition hover:bg-brand-800">
            <i data-lucide="filter" class="h-5 w-5"></i> Filter
        </button>

        <a href="{{ route('owner.pembelian_stok.index') }}"
           class="flex h-[54px] items-center rounded-xl border border-slate-200 bg-white px-6 font-medium text-slate-600 transition hover:bg-slate-50">
            Reset
        </a>
    </form>

    {{-- Tab status --}}
    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}"
           class="rounded-xl border px-4 py-2.5 text-sm font-medium transition
                  {{ $status === '' ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
            Semua Pembelian
        </a>
        @foreach ($statusOptions as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['status' => $key, 'page' => null]) }}"
               class="rounded-xl border px-4 py-2.5 text-sm font-medium transition
                      {{ $status === $key ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Navigasi bulan --}}
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('owner.pembelian_stok.index', ['month' => $prevMonth, 'q' => $search, 'status' => $status]) }}"
           class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="chevron-left" class="h-4 w-4"></i> Bulan sebelumnya
        </a>

        <span class="text-sm font-semibold text-brand-700">{{ $monthLabel }}</span>

        @if ($canGoNext)
            <a href="{{ route('owner.pembelian_stok.index', ['month' => $nextMonth, 'q' => $search, 'status' => $status]) }}"
               class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                Bulan berikutnya <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </a>
        @else
            <span class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-300">
                Bulan berikutnya <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </span>
        @endif
    </div>

    {{-- Info jumlah --}}
    <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Menampilkan {{ $purchases->count() }} dari {{ $purchases->total() }} pembelian</p>
        <p class="text-sm text-slate-500">Klik nomor pembelian untuk melihat rincian</p>
    </div>

    {{-- Riwayat & detail --}}
    <div class="mt-5 grid gap-5 xl:grid-cols-3">

        {{-- Tabel --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-5">
                <h3 class="text-lg font-bold text-slate-900">Riwayat Pembelian</h3>
                <p class="mt-1 text-sm text-slate-500">Daftar pembelian bahan baku pada periode ini.</p>
            </div>

            @if ($purchases->isEmpty())
                <div class="px-6 py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                        <i data-lucide="shopping-bag" class="h-6 w-6"></i>
                    </div>
                    <p class="mt-4 font-semibold text-slate-900">Pembelian tidak ditemukan</p>
                    <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci, status, atau periode pembelian.</p>
                    <a href="{{ route('owner.pembelian_stok.index') }}" class="mt-4 inline-block text-sm font-semibold text-brand-700 hover:underline">Reset filter</a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">No. Pembelian</th>
                                <th class="px-5 py-3 font-semibold">Tanggal</th>
                                <th class="px-5 py-3 font-semibold">Supplier</th>
                                <th class="px-5 py-3 font-semibold">Total</th>
                                <th class="px-5 py-3 font-semibold">Status</th>
                                <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($purchases as $purchase)
                                @php
                                    $detailUrl = route('owner.pembelian_stok.index', [
                                        'month' => $month->format('Y-m'),
                                        'purchase' => $purchase->id,
                                        'q' => $search,
                                        'status' => $status,
                                    ]);
                                @endphp
                                <tr class="transition hover:bg-slate-50 {{ $selected?->id === $purchase->id ? 'bg-brand-50' : '' }}">
                                    <td class="px-5 py-3">
                                        <a href="{{ $detailUrl }}" class="font-semibold text-brand-700 hover:underline">{{ $purchase->purchase_number }}</a>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $purchase->date_label }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $purchase->supplier->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 font-semibold text-brand-700">{{ \App\Models\Purchase::rupiah($purchase->total) }}</td>
                                    <td class="px-5 py-3">
                                        <span class="rounded-lg px-2.5 py-1 text-xs font-medium {{ $statusColors[$purchase->status] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ $purchase->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end">
                                            <a href="{{ $detailUrl }}"
                                               class="flex h-9 items-center gap-2 rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-900 hover:bg-slate-50">
                                                <i data-lucide="eye" class="h-4 w-4"></i> Lihat
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($purchases->hasPages())
                <div class="border-t border-slate-200 p-5">
                    <nav class="flex flex-wrap items-center gap-2 text-sm font-semibold">
                        @if ($purchases->onFirstPage())
                            <span class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-slate-300">Sebelumnya</span>
                        @else
                            <a href="{{ $purchases->previousPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 hover:bg-slate-50">Sebelumnya</a>
                        @endif

                        @foreach (range(1, $purchases->lastPage()) as $p)
                            <a href="{{ $purchases->url($p) }}"
                               class="flex h-10 w-10 items-center justify-center rounded-lg border
                                      {{ $p === $purchases->currentPage() ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                                {{ $p }}
                            </a>
                        @endforeach

                        @if ($purchases->hasMorePages())
                            <a href="{{ $purchases->nextPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 hover:bg-slate-50">Berikutnya</a>
                        @else
                            <span class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-slate-300">Berikutnya</span>
                        @endif
                    </nav>
                </div>
            @endif
        </div>

        {{-- Detail --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-7">
            @if ($selected)
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Pembelian</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $selected->purchase_number }}</p>
                    </div>
                    <span class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-medium {{ $statusColors[$selected->status] ?? 'bg-slate-100 text-slate-600' }}">
                        {{ $selected->status_label }}
                    </span>
                </div>

                <div class="mt-6 space-y-3 border-b border-slate-200 pb-5 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Supplier</span>
                        <span class="text-right font-semibold text-slate-900">{{ $selected->supplier->name }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Tanggal</span>
                        <span class="text-slate-900">{{ $selected->date_label }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Dicatat oleh</span>
                        <span class="text-slate-900">{{ $selected->creator?->name ?? '-' }}</span>
                    </div>
                    @if ($selected->supplier_invoice_number)
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">No. invoice supplier</span>
                            <span class="text-slate-900">{{ $selected->supplier_invoice_number }}</span>
                        </div>
                    @endif
                </div>

                <div class="space-y-3 py-5">
                    <h4 class="text-sm font-semibold text-slate-900">Rincian bahan baku</h4>
                    @foreach ($selected->items as $item)
                        <div class="flex justify-between gap-3 text-sm">
                            <div>
                                <p class="font-medium text-slate-900">{{ $item->ingredient_name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ \App\Models\Purchase::qty($item->quantity_received) }} / {{ \App\Models\Purchase::qty($item->quantity_ordered) }} {{ $item->unit }}
                                </p>
                            </div>
                            <span class="shrink-0 whitespace-nowrap font-medium text-slate-900">{{ \App\Models\Purchase::rupiah($item->subtotal) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-2 border-t border-slate-200 pt-5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Subtotal</span>
                        <span class="font-medium text-slate-900">{{ \App\Models\Purchase::rupiah($selected->subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Diskon</span>
                        <span class="font-medium text-slate-900">{{ \App\Models\Purchase::rupiah($selected->discount) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Biaya tambahan</span>
                        <span class="font-medium text-slate-900">{{ \App\Models\Purchase::rupiah($selected->additional_cost) }}</span>
                    </div>
                    @if ($selected->notes)
                        <p class="pt-2 text-xs text-slate-500">Catatan: {{ $selected->notes }}</p>
                    @endif
                    <div class="flex items-baseline justify-between gap-3 border-t border-slate-200 pt-4">
                        <span class="font-semibold text-slate-900">Total</span>
                        <span class="text-2xl font-bold text-brand-700">{{ \App\Models\Purchase::rupiah($selected->total) }}</span>
                    </div>
                </div>

                <div class="mt-6 space-y-3">
                    @if ($selected->isReceivable())
                        <button type="button" @click="receiveModal = true"
                                class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 font-semibold text-white transition hover:bg-brand-800">
                            <i data-lucide="package-check" class="h-5 w-5"></i> Konfirmasi Penerimaan
                        </button>
                    @endif

                    @if ($selected->isEditable())
                        <a href="{{ route('owner.pembelian_stok.edit', $selected->id) }}"
                           class="flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 font-semibold text-slate-900 transition hover:bg-slate-50">
                            <i data-lucide="pencil" class="h-5 w-5"></i> Edit Pembelian
                        </a>
                    @endif

                    @if ($selected->isCancellable())
                        <button type="button" @click="cancelModal = true"
                                class="flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-red-200 font-semibold text-red-600 transition hover:bg-red-50">
                            <i data-lucide="ban" class="h-5 w-5"></i> Batalkan Pembelian
                        </button>
                    @endif
                </div>
            @else
                <div class="py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                        <i data-lucide="package-open" class="h-6 w-6"></i>
                    </div>
                    <p class="mt-4 font-semibold text-slate-900">Belum ada pembelian dipilih</p>
                    <p class="mt-1 text-sm text-slate-500">Pilih transaksi dari tabel untuk melihat rinciannya.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Footer --}}
    <div class="mt-10 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
        <span>© {{ date('Y') }} SEPARMAN · Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletInfo?->branch }}, {{ $outletInfo?->city }}</span>
    </div>

    {{-- MODAL TERIMA BARANG --}}
    @if ($selected?->isReceivable())
        <div x-show="receiveModal" x-cloak class="fixed inset-0 z-40 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/50" @click="receiveModal = false"></div>

            <div class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-7 shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">Terima barang</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $selected->purchase_number }}</p>
                    </div>
                    <button type="button" @click="receiveModal = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('owner.pembelian_stok.receive', $selected->id) }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label class="text-sm font-semibold text-slate-900">Tanggal penerimaan</label>
                        <input type="date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}"
                               max="{{ now()->toDateString() }}" min="{{ $selected->purchase_date->format('Y-m-d') }}" required
                               class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                    </div>

                    <p class="text-sm text-slate-500">Masukkan jumlah bahan yang benar-benar diterima.</p>

                    @foreach ($selected->items as $item)
                        <div>
                            <label class="text-sm font-semibold text-slate-900">
                                {{ $item->ingredient_name }}
                                <span class="font-normal text-slate-400">(Sisa: {{ \App\Models\Purchase::qty($item->quantity_remaining) }} {{ $item->unit }})</span>
                            </label>
                            <input type="number" name="items[{{ $item->id }}]" min="0" max="{{ $item->quantity_remaining }}" step="0.01" value="0"
                                   class="mt-2 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                        </div>
                    @endforeach

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="receiveModal = false"
                                class="h-12 rounded-xl border border-slate-200 px-6 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="submit"
                                class="h-12 rounded-xl bg-brand-700 px-8 font-semibold text-white hover:bg-brand-800">Simpan Penerimaan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL BATAL --}}
    @if ($selected?->isCancellable())
        <div x-show="cancelModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/50" @click="cancelModal = false"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white p-7 text-center shadow-xl">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-red-600">
                    <i data-lucide="ban" class="h-6 w-6"></i>
                </div>
                <h3 class="mt-4 text-lg font-bold text-slate-900">Batalkan pembelian?</h3>
                <p class="mt-2 text-sm text-slate-500">
                    Pembelian <b class="text-slate-900">{{ $selected->purchase_number }}</b> akan dibatalkan dan tidak dapat diubah kembali.
                </p>
                <form method="POST" action="{{ route('owner.pembelian_stok.cancel', $selected->id) }}" class="mt-6 flex gap-3">
                    @csrf
                    @method('PATCH')
                    <button type="button" @click="cancelModal = false"
                            class="h-12 flex-1 rounded-xl border border-slate-200 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="h-12 flex-1 rounded-xl bg-red-600 font-semibold text-white hover:bg-red-700">Ya, batalkan</button>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
    function pembelianPage() {
        return {
            receiveModal: false,
            cancelModal: false,

            closeModals() {
                this.receiveModal = false;
                this.cancelModal = false;
            },
        };
    }
</script>
@endsection

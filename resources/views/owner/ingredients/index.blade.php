@extends('layouts.app')

@section('title', 'Bahan Baku')

@section('content')
@php
    $outletInfo = auth()->user()->outlet;

    $init = [
        'baseUrl'       => url('owner/ingredients'),
        'errorForm'     => $errors->any() ? old('_form') : null,
        'movementId'    => old('_movement_ingredient_id'),
        'form'          => [
            'name'       => old('name', ''),
            'stock'      => old('stock', ''),
            'min_stock'  => old('min_stock', ''),
            'unit'       => old('unit', 'kg'),
            'expired_at' => old('expired_at', ''),
        ],
        'movementForm'  => [
            'movement_type' => old('movement_type', 'stock_in'),
            'quantity'      => old('quantity', ''),
            'target_stock'  => old('target_stock', ''),
            'notes'         => old('notes', ''),
        ],
        'itemsMap'      => $items->getCollection()->mapWithKeys(fn ($i) => [
            (string) $i->id => [
                'id'         => $i->id,
                'name'       => $i->name,
                'unit'       => $i->unit,
                'stock'      => (float) $i->stock,
                'stock_text' => $i->formatted_stock,
            ],
        ])->all(),
    ];
@endphp

<div x-data="ingredientPage(@js($init))" x-init="initPage()">

    {{-- Breadcrumb & Header --}}
    <div class="text-xs text-slate-400">
        <span>Ruang Owner</span>
        <span class="mx-1.5">&rsaquo;</span>
        <span class="font-medium text-slate-600">Bahan Baku</span>
    </div>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">Bahan Baku</h1>
            <p class="mt-1.5 text-slate-500">Pantau persediaan, batas minimum, dan masa simpan bahan.</p>
        </div>
        <button type="button" @click="openCreate()"
                class="flex h-12 shrink-0 items-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white transition hover:bg-brand-800">
            <i data-lucide="plus" class="h-4 w-4"></i> Tambah Bahan Baku
        </button>
    </div>

    {{-- Notifikasi sukses / error --}}
    @if (session('success'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
             class="mt-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <i data-lucide="circle-check" class="h-5 w-5 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any() && ! old('_form'))
        <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 3 Kartu Statistik --}}
    <div class="mt-6 grid gap-5 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-600">Jenis bahan baku</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <i data-lucide="package" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-slate-900">{{ $stats['total'] }} bahan</p>
            <p class="mt-2 text-xs text-emerald-700">
                Tercatat di {{ $outletInfo?->branch ? 'Cabang ' . $outletInfo->branch : 'Outlet aktif' }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-600">Stok menipis</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <i data-lucide="alert-triangle" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-slate-900">{{ $stats['low_or_crit'] }} bahan</p>
            <p class="mt-2 text-xs text-amber-700">Di bawah atau menyentuh batas minimum</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-600">Mendekati kedaluwarsa</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <i data-lucide="calendar-clock" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-slate-900">{{ $stats['expiring_soon'] }} bahan</p>
            <p class="mt-2 text-xs text-amber-700">
                Gunakan dalam 3 hari ke depan
                @if ($stats['expired'] > 0)
                    &middot; <span class="font-semibold text-red-600">{{ $stats['expired'] }} kedaluwarsa</span>
                @endif
            </p>
        </div>
    </div>

    {{-- Notifikasi Stok Menipis / Kritis --}}
    @if ($stockAlerts->isNotEmpty())
        <div class="mt-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 px-5 py-4 text-sm text-amber-900">
            <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
            <div>
                <p class="font-semibold">Perhatian: Terdapat bahan baku dengan stok menipis atau kritis</p>
                <p class="mt-1 text-xs leading-relaxed text-amber-800">
                    @foreach ($stockAlerts as $alert)
                        <span class="font-semibold">{{ $alert->name }}</span>
                        ({{ $alert->formatted_stock }} {{ $alert->unit }}, min. {{ $alert->formatted_min_stock }} {{ $alert->unit }} — {{ $alert->stock_status_label }})@if (! $loop->last), @endif
                    @endforeach
                    . Segera lakukan pengadaan atau penyesuaian stok.
                </p>
            </div>
        </div>
    @endif

    {{-- Banner Prioritas Kedaluwarsa / FEFO --}}
    @if ($expiryAlerts->isNotEmpty())
        <div class="mt-4 flex items-start gap-3 rounded-2xl border border-amber-200/90 bg-amber-50/60 px-5 py-4 text-sm text-amber-950">
            <i data-lucide="calendar-clock" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700"></i>
            <div>
                <p class="font-semibold">Prioritaskan bahan dengan masa simpan terdekat</p>
                <p class="mt-1 text-xs leading-relaxed text-amber-800">
                    @foreach ($expiryAlerts as $expItem)
                        <span class="font-semibold">{{ $expItem->name }}</span>
                        ({{ $expItem->formatted_expired_at }} — {{ $expItem->expiry_status_label }})@if (! $loop->last), @endif
                    @endforeach
                    . Gunakan stok lama terlebih dahulu (FEFO).
                </p>
            </div>
        </div>
    @endif

    {{-- Card Persediaan Bahan Baku --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Persediaan bahan baku</h2>
                <p class="mt-0.5 text-xs text-slate-400">Terakhir diperbarui {{ now()->translatedFormat('d F Y · H:i') }}</p>
            </div>
            <a href="{{ route('owner.ingredients.export', request()->query()) }}"
               class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="download" class="h-4 w-4"></i> Ekspor stok
            </a>
        </div>

        {{-- Pencarian & Filter --}}
        <form method="GET" action="{{ route('owner.ingredients.index') }}" class="mt-5 flex flex-wrap gap-3">
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <i data-lucide="search" class="h-4 w-4"></i>
                </span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama bahan baku..."
                       class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-sm text-slate-900 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
            </div>

            <select name="stock_status" onchange="this.form.submit()"
                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700 outline-none focus:border-brand-700 sm:w-52">
                <option value="">Semua status stok</option>
                <option value="safe"     @selected(request('stock_status') === 'safe')>Aman</option>
                <option value="low"      @selected(request('stock_status') === 'low')>Menipis</option>
                <option value="critical" @selected(request('stock_status') === 'critical')>Kritis</option>
            </select>

            <select name="expiry_status" onchange="this.form.submit()"
                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700 outline-none focus:border-brand-700 sm:w-52">
                <option value="">Semua kedaluwarsa</option>
                <option value="safe"          @selected(request('expiry_status') === 'safe')>Aman</option>
                <option value="expiring_soon" @selected(request('expiry_status') === 'expiring_soon')>Mendekati Kedaluwarsa</option>
                <option value="expired"       @selected(request('expiry_status') === 'expired')>Kedaluwarsa</option>
                <option value="unset"         @selected(request('expiry_status') === 'unset')>Belum diatur</option>
            </select>

            @if (request()->filled('q') || request()->filled('stock_status') || request()->filled('expiry_status'))
                <a href="{{ route('owner.ingredients.index') }}"
                   class="inline-flex h-11 items-center rounded-xl border border-slate-200 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </form>

        {{-- Tabel --}}
        @if ($items->isEmpty())
            <div class="mt-6 rounded-xl border border-dashed border-slate-200 px-6 py-12 text-center">
                <p class="font-semibold text-slate-900">Data bahan baku tidak ditemukan</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci pencarian atau filter status.</p>
            </div>
        @else
            <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100">
                <table class="w-full min-w-[880px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-500">
                        <tr>
                            <th class="px-4 py-3.5">Nama Bahan Baku</th>
                            <th class="px-4 py-3.5">Stok Saat Ini</th>
                            <th class="px-4 py-3.5">Minimum Stok</th>
                            <th class="px-4 py-3.5">Satuan</th>
                            <th class="px-4 py-3.5">Kedaluwarsa</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            @php
                                $stockBadge = match ($item->stock_status_key) {
                                    'critical' => 'bg-red-50 text-red-700 border border-red-200',
                                    'low'      => 'bg-amber-50 text-amber-700 border border-amber-200',
                                    default    => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                };

                                $expiryTextClass = match ($item->expiry_status_key) {
                                    'expired'       => 'text-red-600 font-semibold',
                                    'expiring_soon' => 'text-amber-700 font-medium',
                                    'safe'          => 'text-slate-700',
                                    default         => 'text-slate-400',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3.5 font-medium text-slate-900">{{ $item->name }}</td>
                                <td class="px-4 py-3.5 text-slate-700">{{ $item->formatted_stock }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $item->formatted_min_stock }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $item->unit }}</td>
                                <td class="px-4 py-3.5 text-xs {{ $expiryTextClass }}">
                                    <div>{{ $item->formatted_expired_at }}</div>
                                    @if ($item->expiry_status_key !== 'unset')
                                        <div class="mt-0.5 text-[11px] font-normal text-slate-400">{{ $item->expiry_status_label }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $stockBadge }}">
                                        {{ $item->stock_status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2 text-xs font-semibold">
                                        <button type="button" @click="openMovement(@js($item->id))"
                                                class="text-slate-700 hover:text-brand-700 hover:underline">Stok</button>
                                        <span class="text-slate-300">&middot;</span>
                                        <button type="button" @click="openEdit(@js($item->toForm()))"
                                                class="text-brand-700 hover:underline">Edit</button>
                                        <span class="text-slate-300">&middot;</span>
                                        <button type="button" @click="confirmDelete(@js($item->id), @js($item->name))"
                                                class="text-red-600 hover:underline">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Pagination & Info --}}
        <div class="mt-5 flex flex-wrap items-center justify-between gap-4 text-xs text-slate-500">
            <p>
                Menampilkan {{ $items->firstItem() ?? 0 }}&ndash;{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} bahan baku
            </p>

            @if ($items->hasPages())
                <nav class="flex items-center gap-1.5 font-semibold">
                    @if ($items->onFirstPage())
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-300">&lsaquo;</span>
                    @else
                        <a href="{{ $items->previousPageUrl() }}"
                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">&lsaquo;</a>
                    @endif

                    @foreach (range(1, $items->lastPage()) as $p)
                        <a href="{{ $items->url($p) }}"
                           class="flex h-8 w-8 items-center justify-center rounded-lg border
                                  {{ $p === $items->currentPage() ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            {{ $p }}
                        </a>
                    @endforeach

                    @if ($items->hasMorePages())
                        <a href="{{ $items->nextPageUrl() }}"
                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">&rsaquo;</a>
                    @else
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-300">&rsaquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    </div>

    {{-- Riwayat Pergerakan Stok Terbaru --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Riwayat pergerakan stok terbaru</h2>
                <p class="mt-0.5 text-xs text-slate-400">10 pencatatan stok masuk, keluar, dan penyesuaian terakhir di cabang ini</p>
            </div>
        </div>

        @if ($recentMovements->isEmpty())
            <p class="mt-4 text-xs text-slate-400">Belum ada riwayat pergerakan stok tercatat.</p>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-100">
                <table class="w-full min-w-[820px] text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50/80 font-semibold text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Bahan Baku</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Jumlah</th>
                            <th class="px-4 py-3">Stok (Sebelum &rarr; Sesudah)</th>
                            <th class="px-4 py-3">Catatan</th>
                            <th class="px-4 py-3">Petugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentMovements as $mv)
                            @php
                                $mvBadge = match ($mv->movement_type) {
                                    'purchase_in', 'stock_in', 'adjustment_in' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                    'stock_out', 'adjustment_out'              => 'bg-amber-50 text-amber-700 border border-amber-200',
                                    default                                      => 'bg-slate-100 text-slate-700 border border-slate-200',
                                };
                                $unit = $mv->ingredient?->unit ?? '';
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3 text-slate-500">{{ $mv->created_at?->translatedFormat('d M Y · H:i') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $mv->ingredient?->name ?? 'Bahan #' . $mv->ingredient_id }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $mvBadge }}">
                                        {{ $mv->movement_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-800">
                                    {{ $mv->is_positive ? '+' : '-' }}{{ $mv->formatted_quantity }} {{ $unit }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $mv->formatted_stock_before }} &rarr; <span class="font-semibold text-slate-900">{{ $mv->formatted_stock_after }}</span> {{ $unit }}
                                </td>
                                <td class="px-4 py-3 text-slate-500">{{ $mv->notes ?: '-' }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $mv->user?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Legenda Status --}}
    <div class="mt-5 flex flex-wrap items-center gap-5 rounded-xl border border-slate-200/80 bg-white px-5 py-3.5 text-xs text-slate-500">
        <span class="inline-flex items-center gap-1.5">
            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700">Aman</span>
            <span>Stok di atas batas minimum / masa simpan aman</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 font-semibold text-amber-700">Menipis</span>
            <span>Stok menyentuh atau di bawah batas minimum</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="rounded-full bg-red-50 px-2.5 py-0.5 font-semibold text-red-700">Kritis</span>
            <span>Stok habis, jauh di bawah minimum, atau kedaluwarsa</span>
        </span>
    </div>

    {{-- Footer --}}
    <div class="mt-8 flex flex-wrap justify-between gap-2 text-xs text-slate-400">
        <span>&copy; {{ date('Y') }} SEPARMAN &middot; Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletInfo?->branch ? 'Cabang ' . $outletInfo->branch . ', ' . $outletInfo->city : 'SEPARMAN' }}</span>
    </div>

    {{-- MODAL PERGERAKAN STOK (MASUK / KELUAR / PENYESUAIAN) --}}
    <div x-show="movementModal" x-cloak class="fixed inset-0 z-40 flex items-center justify-center p-4" @keydown.escape.window="movementModal = false">
        <div class="absolute inset-0 bg-slate-900/50" @click="movementModal = false"></div>

        <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Kelola Stok Bahan Baku</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        <span class="font-semibold text-slate-800" x-text="activeIngredient ? activeIngredient.name : ''"></span>
                        &middot; Stok saat ini: <span class="font-semibold text-brand-700" x-text="activeIngredient ? (activeIngredient.stock_text + ' ' + activeIngredient.unit) : ''"></span>
                    </p>
                </div>
                <button type="button" @click="movementModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            @if ($errors->any() && old('_form') === 'movement')
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" :action="activeIngredient ? (baseUrl + '/' + activeIngredient.id + '/movements') : '#'" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="_form" value="movement">
                <input type="hidden" name="_movement_ingredient_id" :value="activeIngredient ? activeIngredient.id : ''">

                <div>
                    <label class="text-sm font-semibold text-slate-900">Jenis pergerakan</label>
                    <select name="movement_type" x-model="movementForm.movement_type"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm outline-none focus:border-brand-700">
                        <option value="stock_in">Stok Masuk (+)</option>
                        <option value="stock_out">Stok Keluar (-)</option>
                        <option value="adjustment">Penyesuaian Stok / Opname</option>
                    </select>
                </div>

                <div x-show="movementForm.movement_type !== 'adjustment'">
                    <label class="text-sm font-semibold text-slate-900">
                        Jumlah (<span x-text="activeIngredient ? activeIngredient.unit : 'unit'"></span>)
                    </label>
                    <input type="number" step="0.01" min="0.01" name="quantity" x-model="movementForm.quantity"
                           :required="movementForm.movement_type !== 'adjustment'"
                           placeholder="Contoh: 5"
                           class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>

                <div x-show="movementForm.movement_type === 'adjustment'">
                    <label class="text-sm font-semibold text-slate-900">
                        Stok aktual hasil opname (<span x-text="activeIngredient ? activeIngredient.unit : 'unit'"></span>)
                    </label>
                    <input type="number" step="0.01" min="0" name="target_stock" x-model="movementForm.target_stock"
                           :required="movementForm.movement_type === 'adjustment'"
                           placeholder="Masukkan stok fisik terbaru"
                           class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>

                <div>
                    <label class="text-sm font-semibold text-slate-900">
                        Catatan <span class="font-normal text-slate-400">(opsional)</span>
                    </label>
                    <input type="text" name="notes" x-model="movementForm.notes" maxlength="255"
                           placeholder="Contoh: Pemakaian produksi atau stok opname sore"
                           class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="movementModal = false"
                            class="h-11 rounded-xl border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="h-11 rounded-xl bg-brand-700 px-6 text-sm font-semibold text-white hover:bg-brand-800">
                        Simpan Pergerakan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT --}}
    <div x-show="modal" x-cloak class="fixed inset-0 z-40 flex items-center justify-center p-4" @keydown.escape.window="modal = false">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = false"></div>

        <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900" x-text="mode === 'edit' ? 'Edit Bahan Baku' : 'Tambah Bahan Baku'"></h3>
                <button type="button" @click="modal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            @if ($errors->any() && old('_form') !== 'movement')
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" :action="action" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="_form" :value="mode === 'edit' ? 'edit:' + editId : 'create'">
                <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>

                <div>
                    <label class="text-sm font-semibold text-slate-900">Nama bahan baku</label>
                    <input type="text" name="name" x-model="form.name" required maxlength="255"
                           placeholder="Contoh: Ceker Ayam"
                           class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="text-sm font-semibold text-slate-900">Stok saat ini</label>
                        <input type="number" step="0.01" min="0" name="stock" x-model="form.stock" required
                               class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-slate-900">Minimum stok</label>
                        <input type="number" step="0.01" min="0" name="min_stock" x-model="form.min_stock" required
                               class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-slate-900">Satuan</label>
                        <input type="text" name="unit" x-model="form.unit" required maxlength="50"
                               placeholder="kg, gram, pcs, bungkus, liter"
                               class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                    </div>
                </div>

                <div>
                    <label class="text-sm font-semibold text-slate-900">
                        Tanggal kedaluwarsa <span class="font-normal text-slate-400">(opsional)</span>
                    </label>
                    <input type="date" name="expired_at" x-model="form.expired_at"
                           class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="modal = false"
                            class="h-11 rounded-xl border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="h-11 rounded-xl bg-brand-700 px-6 text-sm font-semibold text-white hover:bg-brand-800">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL HAPUS --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="del = null">
        <div class="absolute inset-0 bg-slate-900/50" @click="del = null"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-xl">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <i data-lucide="trash-2" class="h-5 w-5"></i>
            </div>
            <h3 class="mt-4 text-lg font-bold text-slate-900">Hapus bahan baku?</h3>
            <p class="mt-2 text-sm text-slate-500">
                Bahan baku <b class="text-slate-900" x-text="del ? del.name : ''"></b> akan dihapus permanen.
            </p>
            <form method="POST" :action="del ? baseUrl + '/' + del.id : '#'" class="mt-6 flex gap-3">
                @csrf
                @method('DELETE')
                <button type="button" @click="del = null"
                        class="h-11 flex-1 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                        class="h-11 flex-1 rounded-xl bg-red-600 text-sm font-semibold text-white hover:bg-red-700">
                    Ya, hapus
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function ingredientPage(init) {
        return {
            baseUrl: init.baseUrl,
            itemsMap: init.itemsMap || {},
            modal: false,
            movementModal: false,
            mode: 'create',
            editId: null,
            activeIngredient: null,
            del: null,
            form: init.form,
            movementForm: init.movementForm,

            initPage() {
                if (init.errorForm) {
                    if (init.errorForm === 'movement') {
                        this.activeIngredient = this.itemsMap[String(init.movementId)] || null;
                        this.movementModal = true;
                    } else {
                        if (init.errorForm.indexOf('edit:') === 0) {
                            this.mode = 'edit';
                            this.editId = init.errorForm.split(':')[1];
                        }
                        this.modal = true;
                    }
                }
            },

            get action() {
                return this.mode === 'edit' ? this.baseUrl + '/' + this.editId : this.baseUrl;
            },

            openCreate() {
                this.mode = 'create';
                this.editId = null;
                this.form = { name: '', stock: '', min_stock: '', unit: 'kg', expired_at: '' };
                this.modal = true;
            },

            openEdit(item) {
                this.mode = 'edit';
                this.editId = item.id;
                this.form = {
                    name: item.name,
                    stock: item.stock,
                    min_stock: item.min_stock,
                    unit: item.unit,
                    expired_at: item.expired_at || '',
                };
                this.modal = true;
            },

            openMovement(id) {
                const target = this.itemsMap[String(id)] || null;
                this.activeIngredient = target;
                this.movementForm = {
                    movement_type: 'stock_in',
                    quantity: '',
                    target_stock: target ? target.stock : '',
                    notes: '',
                };
                this.movementModal = true;
            },

            confirmDelete(id, name) {
                this.del = { id: id, name: name };
            },
        };
    }
</script>
@endsection
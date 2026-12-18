@extends('layouts.app')

@section('title', $purchase->exists ? 'Edit Pembelian' : 'Catat Pembelian')

@section('content')
@php
    $isEdit = $purchase->exists;

    $num = function ($value): string {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    };

    $oldItems = old('items');

    if (is_array($oldItems)) {
        $initialItems = array_values(array_map(fn($row) => [
            'ingredient_name' => (string) ($row['ingredient_name'] ?? ''),
            'unit'            => (string) ($row['unit'] ?? ''),
            'quantity'        => (string) ($row['quantity'] ?? ''),
            'unit_price'      => (string) ($row['unit_price'] ?? ''),
        ], $oldItems));
    } elseif ($isEdit) {
        $initialItems = $purchase->items->map(fn($item) => [
            'ingredient_name' => $item->ingredient_name,
            'unit'            => $item->unit,
            'quantity'        => $num($item->quantity_ordered),
            'unit_price'      => $num($item->unit_price),
        ])->values()->all();
    } else {
        $initialItems = [[
            'ingredient_name' => '',
            'unit'            => '',
            'quantity'        => '',
            'unit_price'      => '',
        ]];
    }

    $units = array_values(array_unique(array_merge(
        ['kg', 'gram', 'liter', 'pcs', 'bungkus'],
        $ingredients->pluck('unit')->filter()->all()
    )));

    $init = [
        'supplierId'      => (string) old('supplier_id', $isEdit ? (string) $purchase->supplier_id : ''),
        'newSupplier'     => (string) old('new_supplier_name', ''),
        'newSupplierPhone'=> (string) old('new_supplier_phone', ''),
        'purchaseDate'    => (string) old('purchase_date', $purchase->purchase_date?->toDateString() ?? now()->toDateString()),
        'invoice'         => (string) old('supplier_invoice_number', $isEdit ? (string) $purchase->supplier_invoice_number : ''),
        'discount'        => (string) old('discount', $isEdit ? $num($purchase->discount) : '0'),
        'additionalCost'  => (string) old('additional_cost', $isEdit ? $num($purchase->additional_cost) : '0'),
        'notes'           => (string) old('notes', $isEdit ? (string) $purchase->notes : ''),
        'items'           => $initialItems,
    ];
@endphp

<div x-data="pembelianForm(@js($init))" x-init="initForm()">

    {{-- Judul --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">{{ $isEdit ? 'Edit Pembelian' : 'Catat Pembelian' }}</h1>
            <p class="mt-2 text-slate-500">
                {{ $isEdit ? 'Perbarui rincian pembelian sebelum barang diterima.' : 'Isi rincian pembelian bahan baku dari supplier.' }}
            </p>
        </div>
        <a href="{{ route('owner.pembelian_stok.index') }}"
           class="flex h-[54px] shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 font-semibold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-5 w-5"></i> Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $isEdit ? route('owner.pembelian_stok.update', $purchase->id) : route('owner.pembelian_stok.store') }}"
          class="mt-8 space-y-6">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- Informasi pembelian --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-7">
            <h2 class="text-lg font-bold text-slate-900">Informasi pembelian</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih supplier dan tanggal pembelian.</p>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-semibold text-slate-900">Supplier</label>
                    <select name="supplier_id" x-model="form.supplierId" required
                            class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                        <option value="">Pilih supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                        <option value="new">+ Supplier baru</option>
                    </select>
                </div>

                <div>
                    <label class="text-sm font-semibold text-slate-900">Tanggal pembelian</label>
                    <input type="date" name="purchase_date" x-model="form.purchaseDate" max="{{ now()->toDateString() }}" required
                           class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
            </div>

            <div x-show="form.supplierId === 'new'" x-cloak class="mt-4 grid gap-4 rounded-xl bg-brand-50 p-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-semibold text-slate-900">Nama supplier baru</label>
                    <input type="text" name="new_supplier_name" x-model="form.newSupplier" maxlength="255"
                           placeholder="Nama supplier"
                           class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
                <div>
                    <label class="text-sm font-semibold text-slate-900">Telepon <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="new_supplier_phone" x-model="form.newSupplierPhone" maxlength="30"
                           placeholder="08xxxxxxxxxx"
                           class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
            </div>

            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div class="md:col-span-1">
                    <label class="text-sm font-semibold text-slate-900">No. invoice supplier <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="supplier_invoice_number" x-model="form.invoice" maxlength="100"
                           placeholder="INV/001"
                           class="mt-2 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
                <div>
                    <label class="text-sm font-semibold text-slate-900">Diskon (Rp)</label>
                    <input type="number" name="discount" x-model="form.discount" min="0" step="0.01"
                           class="mt-2 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
                <div>
                    <label class="text-sm font-semibold text-slate-900">Biaya tambahan (Rp)</label>
                    <input type="number" name="additional_cost" x-model="form.additionalCost" min="0" step="0.01"
                           class="mt-2 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                </div>
            </div>
        </section>

        {{-- Bahan baku --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Bahan baku</h2>
                    <p class="mt-1 text-sm text-slate-500">Bahan baru akan otomatis ditambahkan ke master bahan baku.</p>
                </div>
                <button type="button" @click="addItem()"
                        class="flex h-11 items-center gap-2 rounded-xl bg-brand-50 px-4 text-sm font-semibold text-brand-700 transition hover:bg-brand-100">
                    <i data-lucide="plus" class="h-4 w-4"></i> Tambah bahan
                </button>
            </div>

            <datalist id="satuan-bahan">
                @foreach ($units as $unit)
                    <option value="{{ $unit }}"></option>
                @endforeach
            </datalist>

            <div class="mt-5 hidden gap-3 border-b border-slate-200 pb-3 text-xs uppercase tracking-wide text-slate-500 md:grid md:grid-cols-[2fr_1fr_1fr_1fr_44px]">
                <span class="font-semibold">Nama bahan</span>
                <span class="font-semibold">Satuan</span>
                <span class="font-semibold">Jumlah</span>
                <span class="font-semibold">Harga satuan (Rp)</span>
                <span></span>
            </div>

            <template x-for="(item, i) in form.items" :key="i">
                <div class="grid gap-3 border-b border-slate-100 py-4 md:grid-cols-[2fr_1fr_1fr_1fr_44px]">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 md:hidden">Nama bahan</label>
                        <input type="text" :name="'items[' + i + '][ingredient_name]'" x-model="item.ingredient_name" required maxlength="255"
                               placeholder="Contoh: Ceker ayam"
                               class="mt-1 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15 md:mt-0">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 md:hidden">Satuan</label>
                        <input type="text" :name="'items[' + i + '][unit]'" x-model="item.unit" list="satuan-bahan" required maxlength="20"
                               placeholder="kg"
                               class="mt-1 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15 md:mt-0">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 md:hidden">Jumlah</label>
                        <input type="number" :name="'items[' + i + '][quantity]'" x-model="item.quantity" min="0.01" step="0.01" required
                               placeholder="0"
                               class="mt-1 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15 md:mt-0">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 md:hidden">Harga satuan</label>
                        <input type="number" :name="'items[' + i + '][unit_price]'" x-model="item.unit_price" min="0" step="0.01" required
                               placeholder="0"
                               class="mt-1 h-12 w-full rounded-xl border border-slate-200 px-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15 md:mt-0">
                    </div>
                    <div class="flex items-end justify-end">
                        <button type="button" @click="removeItem(i)" :disabled="form.items.length === 1"
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700 transition hover:bg-brand-100 disabled:cursor-not-allowed disabled:opacity-40">
                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <p class="text-xs text-slate-500 md:col-span-4 md:col-start-2" x-show="item.quantity && item.unit_price">
                        Subtotal: <span class="font-semibold text-brand-700" x-text="rupiah(Number(item.quantity) * Number(item.unit_price))"></span>
                    </p>
                </div>
            </template>
        </section>

        {{-- Ringkasan --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-7">
            <h2 class="text-lg font-bold text-slate-900">Ringkasan pembelian</h2>

            <div class="mt-5 grid gap-6 md:grid-cols-2">
                <div>
                    <label class="text-sm font-semibold text-slate-900">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <textarea name="notes" x-model="form.notes" rows="3" maxlength="1000" placeholder="Catatan untuk pembelian ini..."
                              class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15"></textarea>
                </div>

                <div class="space-y-2 rounded-xl bg-slate-50 px-5 py-4 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Subtotal</span>
                        <span class="font-semibold text-slate-900" x-text="rupiah(subtotal)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Diskon</span>
                        <span class="font-semibold text-slate-900" x-text="rupiah(form.discount)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Biaya tambahan</span>
                        <span class="font-semibold text-slate-900" x-text="rupiah(form.additionalCost)"></span>
                    </div>
                    <div class="flex items-baseline justify-between gap-3 border-t border-slate-200 pt-3">
                        <span class="font-semibold text-slate-900">Total</span>
                        <span class="text-2xl font-bold text-brand-700" x-text="rupiah(total)"></span>
                    </div>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('owner.pembelian_stok.index') }}"
               class="flex h-12 items-center rounded-xl border border-slate-200 px-6 font-semibold text-slate-700 transition hover:bg-slate-50">Batal</a>
            <button type="submit"
                    class="h-12 rounded-xl bg-brand-700 px-8 font-semibold text-white transition hover:bg-brand-800">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pembelian' }}
            </button>
        </div>
    </form>

    <div class="mt-10 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
        <span>© {{ date('Y') }} SEPARMAN · Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ auth()->user()->outlet?->branch }}, {{ auth()->user()->outlet?->city }}</span>
    </div>
</div>

<script>
    function pembelianForm(init) {
        return {
            form: init,

            initForm() {
                this.$nextTick(() => lucide.createIcons());
            },

            get subtotal() {
                return this.form.items.reduce((sum, item) =>
                    sum + (Number(item.quantity) || 0) * (Number(item.unit_price) || 0), 0
                );
            },

            get total() {
                const discount = Number(this.form.discount) || 0;
                const additional = Number(this.form.additionalCost) || 0;
                return Math.max(0, this.subtotal - discount + additional);
            },

            addItem() {
                this.form.items.push({ ingredient_name: '', unit: '', quantity: '', unit_price: '' });
                this.$nextTick(() => lucide.createIcons());
            },

            removeItem(index) {
                if (this.form.items.length > 1) {
                    this.form.items.splice(index, 1);
                }
            },

            rupiah(value) {
                return 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value) || 0);
            },
        };
    }
</script>
@endsection

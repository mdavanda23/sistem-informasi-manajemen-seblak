@extends('layouts.app')

@section('title', 'Stok Opname')

@section('content')
@php
    $outletInfo = auth()->user()->outlet;
@endphp

<div x-data="opnamePage()" @keydown.escape.window="completeModal = false">

    {{-- Judul --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">Stok Opname</h1>
            <p class="mt-2 text-slate-500">Cocokkan persediaan sistem dengan jumlah fisik di outlet.</p>
        </div>
        <a href="{{ route('owner.stok_opname.history') }}"
           class="flex h-[54px] shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 font-semibold text-slate-900 transition hover:bg-slate-50">
            <i data-lucide="history" class="h-5 w-5"></i> Riwayat opname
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
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition
             class="mt-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <i data-lucide="circle-alert" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Info sesi opname --}}
    <div class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white px-6 py-5">
        <div class="flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <i data-lucide="clipboard-check" class="h-6 w-6"></i>
            </div>
            <div>
                <p class="text-lg font-semibold text-slate-900">Opname {{ now()->locale('id')->translatedFormat('j F Y') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Dicatat oleh {{ auth()->user()->name }}</p>
            </div>
        </div>
        <span class="rounded-lg bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-700">
            Belum disesuaikan
        </span>
    </div>

    {{-- Peringatan --}}
    <div class="mt-5 flex items-start gap-3 rounded-xl border border-red-100 bg-red-50 px-5 py-4 text-sm text-red-800">
        <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-red-600"></i>
        <div>
            <p class="font-semibold">Hitung stok fisik sebelum menyelesaikan</p>
            <p class="mt-0.5 text-red-700">
                Selisih akan menyesuaikan stok bahan baku setelah opname diselesaikan.
                Pastikan tidak ada transaksi berlangsung saat penghitungan, dan jangan tutup halaman ini
                sebelum selesai karena hitungan belum disimpan.
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('owner.stok_opname.complete') }}">
        @csrf

        <div class="mt-6 grid gap-5 xl:grid-cols-3">

            {{-- Penghitungan bahan --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white xl:col-span-2">
                <div class="px-6 pt-6">
                    <h3 class="text-lg font-bold text-slate-900">Penghitungan bahan</h3>
                    <p class="mt-1 text-sm text-slate-500">Masukkan stok fisik sesuai satuan yang tertera.</p>

                    <div class="relative mt-5">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i data-lucide="search" class="h-5 w-5"></i></span>
                        <input type="search" x-model="search" placeholder="Cari bahan yang ingin dihitung..."
                               class="h-12 w-full rounded-xl border border-slate-200 bg-white pl-12 pr-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th class="px-6 py-3 font-medium">Bahan baku</th>
                                <th class="px-3 py-3 font-medium">Sistem</th>
                                <th class="px-3 py-3 font-medium">Stok fisik</th>
                                <th class="px-3 py-3 font-medium">Selisih</th>
                                <th class="px-6 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            {{-- Semua bahan tetap dirender agar terkirim saat submit; pencarian hanya menyembunyikan --}}
                            <template x-for="item in items" :key="item.id">
                                <tr x-show="visible(item)" class="transition hover:bg-slate-50">
                                    <td class="px-6 py-3">
                                        <p class="font-semibold text-slate-900" x-text="item.name"></p>
                                        <p class="text-xs text-slate-400" x-text="'Satuan: ' + item.unit"></p>
                                    </td>
                                    <td class="px-3 py-3 text-slate-600" x-text="fmt(item.system)"></td>
                                    <td class="px-3 py-3">
                                        <input type="number" min="0" step="0.01" inputmode="decimal"
                                               :name="'physical[' + item.id + ']'"
                                               x-model="item.physical"
                                               class="h-11 w-28 rounded-lg border bg-white px-3 outline-none focus:ring-2 focus:ring-brand-700/15"
                                               :class="state(item) === 'selisih' ? 'border-amber-400 focus:border-amber-500' : 'border-slate-200 focus:border-brand-700'">
                                    </td>
                                    <td class="px-3 py-3 font-semibold"
                                        :class="{
                                            'text-slate-400': state(item) !== 'selisih',
                                            'text-amber-700': state(item) === 'selisih' && diff(item) < 0,
                                            'text-blue-700': state(item) === 'selisih' && diff(item) > 0,
                                        }"
                                        x-text="state(item) === 'belum' ? '-' : fmtSigned(diff(item))"></td>
                                    <td class="px-6 py-3">
                                        <span class="rounded-lg px-2.5 py-1 text-xs font-medium"
                                              :class="{
                                                  'bg-emerald-100 text-emerald-700': state(item) === 'cocok',
                                                  'bg-amber-100 text-amber-700': state(item) === 'selisih',
                                                  'bg-slate-100 text-slate-500': state(item) === 'belum',
                                              }"
                                              x-text="{ cocok: 'Cocok', selisih: 'Selisih', belum: 'Belum' }[state(item)]"></span>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="items.length > 0 && visibleCount === 0" x-cloak>
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                                        <i data-lucide="package-search" class="h-6 w-6"></i>
                                    </div>
                                    <p class="mt-4 font-semibold text-slate-900">Bahan tidak ditemukan</p>
                                    <p class="mt-1 text-sm text-slate-500">Coba gunakan kata kunci lain.</p>
                                </td>
                            </tr>

                            <tr x-show="items.length === 0" x-cloak>
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                                        <i data-lucide="package-open" class="h-6 w-6"></i>
                                    </div>
                                    <p class="mt-4 font-semibold text-slate-900">Belum ada bahan baku</p>
                                    <p class="mt-1 text-sm text-slate-500">Tambahkan bahan baku atau catat pembelian terlebih dahulu.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 px-6 py-4 text-xs text-slate-500">
                    <span x-text="counted + ' dari ' + items.length + ' bahan sudah dihitung'"></span>
                    · Lengkapi semua bahan sebelum menyelesaikan.
                </div>
            </div>

            {{-- Ringkasan --}}
            <div class="h-fit rounded-2xl border border-slate-200 bg-white p-6 xl:sticky xl:top-6">
                <h3 class="text-lg font-bold text-slate-900">Ringkasan opname</h3>

                <div class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Total bahan</span>
                        <span class="font-semibold text-slate-900" x-text="items.length + ' bahan'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Sudah dihitung</span>
                        <span class="font-semibold text-slate-900" x-text="counted + ' bahan'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Stok sesuai</span>
                        <span class="font-semibold text-slate-900" x-text="matched + ' bahan'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Ditemukan selisih</span>
                        <span class="font-semibold text-slate-900" x-text="differing + ' bahan'"></span>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand-700 transition-all duration-300" :style="`width: ${percent}%`"></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500" x-text="percent + '% penghitungan selesai'"></p>
                </div>

                <div class="mt-6">
                    <label for="notes" class="text-sm font-semibold text-slate-900">Catatan selisih</label>
                    <textarea id="notes" name="notes" rows="4"
                              placeholder="Contoh: kerupuk mawar pecah saat penyimpanan; cabai rawit disortir karena rusak."
                              class="mt-2 w-full resize-none rounded-xl border border-slate-200 bg-white p-4 text-sm outline-none placeholder:text-slate-400 focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">{{ old('notes') }}</textarea>
                </div>

                <div class="mt-5">
                    <button type="button" @click="completeModal = true" :disabled="!allCounted"
                            class="flex h-12 w-full items-center justify-center gap-2 rounded-xl font-semibold transition"
                            :class="allCounted
                                ? 'bg-brand-700 text-white hover:bg-brand-800'
                                : 'cursor-not-allowed bg-slate-100 text-slate-400'">
                        <i data-lucide="check-check" class="h-5 w-5"></i> Selesaikan Opname
                    </button>
                </div>

                <p class="mt-4 text-xs text-slate-500" x-show="!allCounted"
                   x-text="'Selesaikan setelah ' + items.length + ' bahan selesai dihitung.'"></p>
            </div>
        </div>

        {{-- MODAL KONFIRMASI (di dalam form agar tombol submit ikut mengirim data) --}}
        <div x-show="completeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/50" @click="completeModal = false"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white p-7 text-center shadow-xl">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <i data-lucide="triangle-alert" class="h-6 w-6"></i>
                </div>
                <h3 class="mt-4 text-lg font-bold text-slate-900">Selesaikan opname?</h3>
                <p class="mt-2 text-sm text-slate-500">
                    Stok <b class="text-slate-900" x-text="differing + ' bahan'"></b> yang berselisih akan
                    disesuaikan dengan stok fisik dan tidak dapat dibatalkan.
                </p>

                <div class="mt-6 flex gap-3">
                    <button type="button" @click="completeModal = false"
                            class="h-12 flex-1 rounded-xl border border-slate-200 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit"
                            class="h-12 flex-1 rounded-xl bg-brand-700 font-semibold text-white hover:bg-brand-800">Ya, selesaikan</button>
                </div>
            </div>
        </div>
    </form>

    {{-- Footer --}}
    <div class="mt-10 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
        <span>© {{ date('Y') }} SEPARMAN · Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletInfo?->branch }}, {{ $outletInfo?->city }}</span>
    </div>
</div>

<script>
    function opnamePage() {
        return {
            items: @js($itemsData),
            search: '',
            completeModal: false,

            // ---- helper ----
            isFilled(item) {
                return item.physical !== null && item.physical !== '' && !isNaN(parseFloat(item.physical));
            },
            diff(item) {
                return Math.round((parseFloat(item.physical) - item.system) * 100) / 100;
            },
            state(item) {
                if (!this.isFilled(item)) return 'belum';
                return this.diff(item) === 0 ? 'cocok' : 'selisih';
            },
            visible(item) {
                const q = this.search.trim().toLowerCase();
                return !q || item.name.toLowerCase().includes(q);
            },
            fmt(n) {
                return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            },
            fmtSigned(n) {
                if (n === 0) return '0';
                return (n > 0 ? '+' : '−') + this.fmt(Math.abs(n));
            },

            // ---- computed ----
            get visibleCount() { return this.items.filter(i => this.visible(i)).length; },
            get counted()   { return this.items.filter(i => this.isFilled(i)).length; },
            get matched()   { return this.items.filter(i => this.state(i) === 'cocok').length; },
            get differing() { return this.items.filter(i => this.state(i) === 'selisih').length; },
            get percent()   { return this.items.length ? Math.round(this.counted / this.items.length * 100) : 0; },
            get allCounted() { return this.items.length > 0 && this.counted === this.items.length; },
        };
    }
</script>
@endsection
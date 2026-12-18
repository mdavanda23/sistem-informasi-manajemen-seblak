@extends('layouts.app')

@section('title', 'Riwayat Opname')

@section('content')
@php
    $outletInfo = auth()->user()->outlet;

    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
@endphp

<div>

    {{-- Judul --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">Riwayat Opname</h1>
            <p class="mt-2 text-slate-500">Daftar penyesuaian stok hasil opname pada periode ini.</p>
        </div>
        <a href="{{ route('owner.stok_opname.index') }}"
           class="flex h-[54px] shrink-0 items-center gap-2 rounded-xl bg-brand-700 px-6 font-semibold text-white transition hover:bg-brand-800">
            <i data-lucide="clipboard-check" class="h-5 w-5"></i> Mulai Opname
        </a>
    </div>

    {{-- Filter bulan --}}
    <form method="GET" action="{{ route('owner.stok_opname.history') }}" class="mt-8 flex flex-wrap gap-4">
        <div class="relative min-w-[220px] flex-1">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><i data-lucide="calendar-days" class="h-5 w-5"></i></span>
            <input type="month" name="month" value="{{ $month->format('Y-m') }}"
                   class="h-[54px] w-full rounded-xl border border-slate-200 bg-white pl-12 pr-4 outline-none focus:border-brand-700 focus:ring-2 focus:ring-brand-700/15">
        </div>

        <button type="submit"
                class="flex h-[54px] items-center gap-2 rounded-xl bg-brand-700 px-6 font-semibold text-white transition hover:bg-brand-800">
            <i data-lucide="filter" class="h-5 w-5"></i> Filter
        </button>

        <a href="{{ route('owner.stok_opname.history') }}"
           class="flex h-[54px] items-center rounded-xl border border-slate-200 bg-white px-6 font-medium text-slate-600 transition hover:bg-slate-50">
            Reset
        </a>
    </form>

    <p class="mt-6 text-sm text-slate-500">
        Menampilkan {{ $movements->count() }} dari {{ $movements->total() }} penyesuaian
        · {{ $month->copy()->locale('id')->translatedFormat('F Y') }}
    </p>

    {{-- Tabel --}}
    <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        @if ($movements->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                    <i data-lucide="clipboard-list" class="h-6 w-6"></i>
                </div>
                <p class="mt-4 font-semibold text-slate-900">Belum ada penyesuaian opname</p>
                <p class="mt-1 text-sm text-slate-500">Hanya bahan yang berselisih yang tercatat di sini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Waktu</th>
                            <th class="px-5 py-3 font-semibold">Bahan baku</th>
                            <th class="px-5 py-3 font-semibold">Sebelum</th>
                            <th class="px-5 py-3 font-semibold">Sesudah</th>
                            <th class="px-5 py-3 font-semibold">Selisih</th>
                            <th class="px-5 py-3 font-semibold">Oleh</th>
                            <th class="px-5 py-3 font-semibold">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($movements as $m)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                    {{ $m->created_at->locale('id')->translatedFormat('j M Y, H:i') }}
                                </td>
                                <td class="px-5 py-3 font-semibold text-slate-900">
                                    {{ $m->ingredient_name }}
                                    <span class="font-normal text-slate-400">({{ $m->ingredient_unit }})</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $fmt($m->stock_before) }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $fmt($m->stock_after) }}</td>
                                @php $delta = round((float) $m->stock_after - (float) $m->stock_before, 2); @endphp
                                <td class="whitespace-nowrap px-5 py-3 font-semibold {{ $delta < 0 ? 'text-amber-700' : 'text-blue-700' }}">
                                    {{ $delta > 0 ? '+' : '−' }}{{ $fmt(abs($delta)) }}
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $m->user_name ?? '-' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $m->notes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($movements->hasPages())
            <div class="border-t border-slate-200 p-5">
                <nav class="flex flex-wrap items-center gap-2 text-sm font-semibold">
                    @if ($movements->onFirstPage())
                        <span class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-slate-300">Sebelumnya</span>
                    @else
                        <a href="{{ $movements->previousPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 hover:bg-slate-50">Sebelumnya</a>
                    @endif

                    @foreach (range(1, $movements->lastPage()) as $p)
                        <a href="{{ $movements->url($p) }}"
                           class="flex h-10 w-10 items-center justify-center rounded-lg border
                                  {{ $p === $movements->currentPage() ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                            {{ $p }}
                        </a>
                    @endforeach

                    @if ($movements->hasMorePages())
                        <a href="{{ $movements->nextPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 hover:bg-slate-50">Berikutnya</a>
                    @else
                        <span class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-slate-300">Berikutnya</span>
                    @endif
                </nav>
            </div>
        @endif
    </div>

    {{-- Footer --}}
    <div class="mt-10 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
        <span>© {{ date('Y') }} SEPARMAN · Kelola lebih rapi, usaha lebih pasti.</span>
        <span>{{ $outletInfo?->branch }}, {{ $outletInfo?->city }}</span>
    </div>
</div>
@endsection
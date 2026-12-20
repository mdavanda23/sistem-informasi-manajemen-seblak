@extends('layouts.app')

@section('title', 'Manajemen Kasir')

@section('content')
@php
    $outlet = auth()->user()->outlet;
@endphp

<div x-data="{
    showCreate: false,
    showEdit: false,
    showPassword: false,
    editAction: '',
    passwordAction: '',
    editForm: { name: '', email: '', shift_label: '' },
    passwordTargetName: '',
    openEdit(cashier) {
        this.editForm = {
            name: cashier.name,
            email: cashier.email,
            shift_label: cashier.shift_label ?? ''
        };
        this.editAction = '{{ url('/owner/cashiers') }}/' + cashier.id;
        this.showEdit = true;
    },
    openPassword(cashier) {
        this.passwordTargetName = cashier.name;
        this.passwordAction = '{{ url('/owner/cashiers') }}/' + cashier.id + '/password';
        this.showPassword = true;
    }
}" class="space-y-6">

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen Kasir</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola akun kasir dan akses operasional outlet Anda.</p>
        </div>
        <button type="button" @click="showCreate = true"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">
            <i data-lucide="user-plus" class="h-4 w-4"></i>
            Tambah Kasir
        </button>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total kasir</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="users" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ $stats['total'] }} orang</p>
            <p class="mt-1 text-xs text-emerald-600">Terdaftar di {{ $outlet?->name ?? 'outlet' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Akun aktif</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="user-check" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ $stats['active'] }} akun</p>
            <p class="mt-1 text-xs text-emerald-600">Memiliki akses ke POS Kasir</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Bertugas hari ini</span>
                <span class="rounded-lg bg-rose-50 p-2 text-brand-700"><i data-lucide="clock" class="h-4 w-4"></i></span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ $stats['on_duty'] }} orang</p>
            <p class="mt-1 truncate text-xs text-emerald-600">{{ $stats['on_duty_nam'] ?: 'Belum ada jadwal shift aktif' }}</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-slate-900">Daftar kasir</h2>
                    <p class="text-xs text-slate-500">Klik nama kasir untuk melihat detail akun.</p>
                </div>

                <form method="GET" action="{{ route('owner.cashiers.index') }}" class="mb-5 flex flex-wrap gap-3">
                    @if ($selectedCashier)
                        <input type="hidden" name="selected" value="{{ $selectedCashier->id }}">
                    @endif
                    <div class="relative min-w-[220px] flex-1">
                        <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email kasir..."
                               class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-4 text-sm focus:border-brand-700 focus:outline-none">
                    </div>
                    <select name="status" onchange="this.form.submit()"
                            class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-700 focus:border-brand-700 focus:outline-none">
                        <option value="all" @selected($status === 'all')>Semua status</option>
                        <option value="active" @selected($status === 'active')>Aktif</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    </select>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-y border-slate-100 bg-slate-50/70 text-xs font-medium text-slate-500">
                                <th class="px-4 py-3">Nama kasir</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Shift</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($cashiers as $cashier)
                                @php $isSelected = $selectedCashier && $selectedCashier->id === $cashier->id; @endphp
                                <tr class="{{ $isSelected ? 'bg-rose-50/50' : 'hover:bg-slate-50' }}">
                                    <td class="px-4 py-3.5 font-medium text-slate-900">
                                        <a href="{{ route('owner.cashiers.index', ['search' => $search, 'status' => $status, 'selected' => $cashier->id]) }}"
                                           class="hover:text-brand-700">
                                            {{ $cashier->name }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600">{{ $cashier->email }}</td>
                                    <td class="px-4 py-3.5 text-slate-600">{{ $cashier->shift_label ?: '—' }}</td>
                                    <td class="px-4 py-3.5">
                                        @if ($cashier->is_active)
                                            <span class="font-medium text-emerald-600">Aktif</span>
                                        @else
                                            <span class="text-slate-400">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <button type="button"
                                                @click="openEdit({ id: {{ $cashier->id }}, name: @js($cashier->name), email: @js($cashier->email), shift_label: @js($cashier->shift_label) })"
                                                class="font-medium text-brand-700 hover:underline">
                                            Edit
                                        </button>
                                        <span class="mx-1 text-slate-300">·</span>
                                        <form method="POST" action="{{ route('owner.cashiers.destroy', $cashier) }}" class="inline"
                                              onsubmit="return confirm('Hapus akun kasir {{ $cashier->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-brand-700 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data kasir yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <p class="mt-4 text-xs text-slate-400">
                    Menampilkan {{ $cashiers->count() }} dari {{ $stats['total'] }} kasir
                </p>
            </div>

            <div class="rounded-2xl border border-rose-100 bg-rose-50/70 p-4 text-xs text-slate-600">
                <p class="font-semibold text-brand-800">Akses kasir sesuai kebutuhan</p>
                <p class="mt-1">Kasir hanya dapat mengakses Dashboard Kasir, POS Kasir, Riwayat Transaksi, dan Notifikasi. Data laba serta manajemen usaha hanya tersedia untuk Owner.</p>
            </div>
        </div>

        <div class="xl:col-span-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Profil kasir</h2>
                    <span class="text-slate-400">•••</span>
                </div>

                @if ($selectedCashier)
                    <div class="flex flex-col items-center text-center">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-rose-100 text-lg font-bold text-brand-700">
                            {{ $selectedCashier->initials }}
                        </div>
                        <p class="mt-3 text-lg font-bold text-slate-900">{{ $selectedCashier->name }}</p>
                        <p class="text-xs text-slate-500">{{ $selectedCashier->email }}</p>
                        <span class="mt-2 rounded-full px-3 py-1 text-xs font-medium {{ $selectedCashier->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $selectedCashier->is_active ? 'Aktif · Terdaftar' : 'Nonaktif' }}
                        </span>
                    </div>

                    <dl class="mt-6 space-y-3 border-t border-slate-100 pt-5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-400">ID kasir</dt>
                            <dd class="font-medium text-slate-800">{{ $selectedCashier->cashier_code }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-400">Bergabung</dt>
                            <dd class="font-medium text-slate-800">{{ $selectedCashier->created_at?->translatedFormat('d F Y') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-400">Shift hari ini</dt>
                            <dd class="font-medium text-slate-800">{{ $selectedCashier->shift_label ?: '—' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-400">Masuk terakhir</dt>
                            <dd class="font-medium text-slate-800">
                                {{ $selectedCashier->last_login_at?->translatedFormat('d M Y, H:i') ?? 'Belum pernah' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Aktivitas hari ini</p>
                        <div class="mt-3 flex justify-between">
                            <span class="text-slate-500">Transaksi</span>
                            <span class="font-semibold text-slate-900">{{ $todayStats['count'] }} transaksi</span>
                        </div>
                        <div class="mt-2 flex justify-between">
                            <span class="text-slate-500">Penjualan</span>
                            <span class="font-semibold text-slate-900">Rp{{ number_format($todayStats['total'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <button type="button"
                                @click="openEdit({ id: {{ $selectedCashier->id }}, name: @js($selectedCashier->name), email: @js($selectedCashier->email), shift_label: @js($selectedCashier->shift_label) })"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            <i data-lucide="pencil" class="h-4 w-4"></i> Edit akun
                        </button>
                        <button type="button"
                                @click="openPassword({ id: {{ $selectedCashier->id }}, name: @js($selectedCashier->name) })"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            <i data-lucide="key-round" class="h-4 w-4"></i> Atur sandi
                        </button>
                    </div>

                    <form method="POST" action="{{ route('owner.cashiers.toggle-status', $selectedCashier) }}" class="mt-4 text-center">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="text-sm font-medium {{ $selectedCashier->is_active ? 'text-brand-700 hover:underline' : 'text-emerald-700 hover:underline' }}">
                            {{ $selectedCashier->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}
                        </button>
                    </form>
                @else
                    <p class="py-10 text-center text-sm text-slate-400">Belum ada akun kasir di outlet ini.</p>
                @endif
            </div>
        </div>
    </div>

    <div x-show="showCreate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
        <div @click.outside="showCreate = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Tambah Kasir</h3>
            <form method="POST" action="{{ route('owner.cashiers.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600">Nama lengkap</label>
                    <input type="text" name="name" required class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">Email</label>
                    <input type="email" name="email" required class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">Shift (opsional)</label>
                    <input type="text" name="shift_label" placeholder="Contoh: 09.00–17.00 atau Libur hari ini" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">Kata sandi</label>
                    <input type="password" name="password" required minlength="8" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">Konfirmasi kata sandi</label>
                    <input type="password" name="password_confirmation" required minlength="8" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
        <div @click.outside="showEdit = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Edit Akun Kasir</h3>
            <form method="POST" :action="editAction" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-slate-600">Nama lengkap</label>
                    <input type="text" name="name" x-model="editForm.name" required class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">Email</label>
                    <input type="email" name="email" x-model="editForm.email" required class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">Shift (opsional)</label>
                    <input type="text" name="shift_label" x-model="editForm.shift_label" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showEdit = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showPassword" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
        <div @click.outside="showPassword = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Atur Sandi Kasir</h3>
            <p class="mt-1 text-xs text-slate-500" x-text="'Akun: ' + passwordTargetName"></p>
            <form method="POST" :action="passwordAction" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-medium text-slate-600">Kata sandi baru</label>
                    <input type="password" name="password" required minlength="8" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">Konfirmasi kata sandi baru</label>
                    <input type="password" name="password_confirmation" required minlength="8" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showPassword = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white">Simpan Sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
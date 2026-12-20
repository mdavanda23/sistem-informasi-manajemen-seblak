<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function index(Request $request): View
    {
        $owner    = $request->user();
        $outletId = $owner->outlet_id;
        $search   = trim((string) $request->query('search', ''));
        $status   = $request->query('status', 'all');

        $baseQuery = User::query()
            ->where('role', 'kasir')
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));

        $allCashiers = (clone $baseQuery)->orderBy('name')->get();

        $cashiers = (clone $baseQuery)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->get();

        $selectedId = (int) $request->query('selected', 0);
        $selectedCashier = $cashiers->firstWhere('id', $selectedId)
            ?? $cashiers->first()
            ?? $allCashiers->first();

        $onDutyCashiers = $allCashiers->filter(function (User $cashier) {
            if (! $cashier->is_active || ! $cashier->shift_label) {
                return false;
            }

            return ! str_contains(strtolower($cashier->shift_label), 'libur');
        });

        $todayStats = $this->getTodayStats($selectedCashier?->id, $outletId);

        $stats = [
            'total'       => $allCashiers->count(),
            'active'      => $allCashiers->where('is_active', true)->count(),
            'on_duty'     => $onDutyCashiers->count(),
            'on_duty_nam' => $onDutyCashiers->pluck('name')->take(3)->implode(', '),
        ];

        return view('owner.cashiers.index', compact(
            'cashiers',
            'allCashiers',
            'selectedCashier',
            'stats',
            'todayStats',
            'search',
            'status'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $request->user();

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'email'       => ['required', 'email', 'max:150', 'unique:users,email'],
            'shift_label' => ['nullable', 'string', 'max:100'],
            'password'    => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $cashier = User::create([
            'outlet_id'   => $owner->outlet_id,
            'name'        => $data['name'],
            'email'       => $data['email'],
            'role'        => 'kasir',
            'shift_label' => $data['shift_label'] ?? null,
            'password'    => $data['password'],
            'is_active'   => true,
        ]);

        return redirect()
            ->route('owner.cashiers.index', ['selected' => $cashier->id])
            ->with('success', 'Akun kasir berhasil ditambahkan.');
    }

    public function update(Request $request, User $cashier): RedirectResponse
    {
        $this->authorizeCashier($request, $cashier);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'email'       => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($cashier->id)],
            'shift_label' => ['nullable', 'string', 'max:100'],
        ]);

        $cashier->update([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'shift_label' => $data['shift_label'] ?? null,
        ]);

        return redirect()
            ->route('owner.cashiers.index', ['selected' => $cashier->id])
            ->with('success', 'Data kasir berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $cashier): RedirectResponse
    {
        $this->authorizeCashier($request, $cashier);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $cashier->update(['password' => $data['password']]);

        return redirect()
            ->route('owner.cashiers.index', ['selected' => $cashier->id])
            ->with('success', 'Sandi akun kasir berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $cashier): RedirectResponse
    {
        $this->authorizeCashier($request, $cashier);

        $cashier->update(['is_active' => ! $cashier->is_active]);

        $label = $cashier->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('owner.cashiers.index', ['selected' => $cashier->id])
            ->with('success', "Akun kasir berhasil {$label}.");
    }

    public function destroy(Request $request, User $cashier): RedirectResponse
    {
        $this->authorizeCashier($request, $cashier);

        if ($this->hasTransactions($cashier->id)) {
            return back()->with('error', 'Kasir sudah memiliki riwayat transaksi. Nonaktifkan akun saja agar histori tetap aman.');
        }

        $cashier->delete();

        return redirect()
            ->route('owner.cashiers.index')
            ->with('success', 'Akun kasir berhasil dihapus.');
    }

    private function authorizeCashier(Request $request, User $cashier): void
    {
        $owner = $request->user();

        abort_unless(
            $cashier->role === 'kasir' && (int) $cashier->outlet_id === (int) $owner->outlet_id,
            403
        );
    }

    private function hasTransactions(int $userId): bool
    {
        if (! Schema::hasTable('transactions')) {
            return false;
        }

        $column = Schema::hasColumn('transactions', 'cashier_id')
            ? 'cashier_id'
            : (Schema::hasColumn('transactions', 'user_id') ? 'user_id' : null);

        if (! $column) {
            return false;
        }

        return DB::table('transactions')->where($column, $userId)->exists();
    }

    private function getTodayStats(?int $userId, ?int $outletId): array
    {
        if (! $userId || ! Schema::hasTable('transactions')) {
            return ['count' => 0, 'total' => 0];
        }

        $column = Schema::hasColumn('transactions', 'cashier_id')
            ? 'cashier_id'
            : (Schema::hasColumn('transactions', 'user_id') ? 'user_id' : null);

        if (! $column) {
            return ['count' => 0, 'total' => 0];
        }

        $query = DB::table('transactions')
            ->where($column, $userId)
            ->whereDate('created_at', now()->toDateString());

        if (Schema::hasColumn('transactions', 'outlet_id') && $outletId) {
            $query->where('outlet_id', $outletId);
        }

        if (Schema::hasColumn('transactions', 'status')) {
            $query->whereIn('status', ['paid', 'completed', 'settled']);
        }

        $amountCol = Schema::hasColumn('transactions', 'total_amount')
            ? 'total_amount'
            : (Schema::hasColumn('transactions', 'grand_total')
                ? 'grand_total'
                : (Schema::hasColumn('transactions', 'total') ? 'total' : null));

        return [
            'count' => (int) (clone $query)->count(),
            'total' => $amountCol ? (float) (clone $query)->sum($amountCol) : 0,
        ];
    }
}
<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IngredientController extends Controller
{
    public function index(Request $request)
    {
        $user     = auth()->user();
        $outletId = (int) $user->outlet_id;
        $baseQuery = Ingredient::where('outlet_id', $outletId);

        $stats = [
            'total'         => (clone $baseQuery)->count(),
            'low_or_crit'   => (clone $baseQuery)->lowOrCriticalStock()->count(),
            'expiring_soon' => (clone $baseQuery)->byExpiryStatus('expiring_soon', 3)->count(),
            'expired'       => (clone $baseQuery)->byExpiryStatus('expired', 3)->count(),
        ];

        $stockAlerts = (clone $baseQuery)
            ->lowOrCriticalStock()
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(5)
            ->get();

        $expiryAlerts = (clone $baseQuery)
            ->expiringSoonOrExpired(3)
            ->orderBy('expired_at')
            ->orderBy('name')
            ->limit(5)
            ->get();

        $query = $this->filteredQuery($request, $outletId);
        $items = $query->paginate(8)->withQueryString();

        $recentMovements = IngredientStockMovement::with(['ingredient', 'user'])
            ->where('outlet_id', $outletId)
            ->latest('id')
            ->limit(10)
            ->get();

        return view('owner.ingredients.index', compact(
            'items',
            'stats',
            'stockAlerts',
            'expiryAlerts',
            'recentMovements'
        ));
    }

    public function store(Request $request)
    {
        $outletId = (int) auth()->user()->outlet_id;
        $data = $this->validated($request, null, $outletId);
        $data['outlet_id'] = $outletId;

        Ingredient::create($data);

        return back()->with('success', 'Bahan baku "' . $data['name'] . '" berhasil ditambahkan.');
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $this->authorizeIngredient($ingredient);

        $outletId = (int) auth()->user()->outlet_id;
        $data = $this->validated($request, $ingredient, $outletId);

        $ingredient->update($data);

        return back()->with('success', 'Bahan baku "' . $ingredient->name . '" berhasil diperbarui.');
    }

    public function destroy(Ingredient $ingredient)
    {
        $this->authorizeIngredient($ingredient);

        $name = $ingredient->name;
        $ingredient->delete();

        return back()->with('success', 'Bahan baku "' . $name . '" berhasil dihapus.');
    }

    public function storeMovement(Request $request, Ingredient $ingredient)
    {
        $this->authorizeIngredient($ingredient);

        $user     = auth()->user();
        $outletId = (int) $user->outlet_id;

        $data = $request->validate([
            'movement_type' => ['required', Rule::in(['stock_in', 'stock_out', 'adjustment'])],
            'quantity'      => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'target_stock'  => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'notes'         => ['nullable', 'string', 'max:255'],
        ], [
            'required' => ':attribute wajib dipilih atau diisi.',
            'in'       => ':attribute tidak valid.',
            'numeric'  => ':attribute harus berupa angka.',
            'min'      => ':attribute minimal :min.',
            'max'      => ':attribute terlalu besar.',
            'string'   => ':attribute tidak valid.',
        ], [
            'movement_type' => 'Jenis pergerakan stok',
            'quantity'      => 'Jumlah stok',
            'target_stock'  => 'Stok hasil opname',
            'notes'         => 'Catatan',
        ]);

        if ($data['movement_type'] === 'adjustment') {
            if (! isset($data['target_stock']) || $data['target_stock'] === '') {
                throw ValidationException::withMessages([
                    'target_stock' => 'Stok hasil opname wajib diisi untuk penyesuaian stok.',
                ]);
            }
        } else {
            if (! isset($data['quantity']) || (float) $data['quantity'] <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah stok harus lebih dari 0.',
                ]);
            }
        }

        DB::transaction(function () use ($ingredient, $data, $outletId, $user) {
            $locked = Ingredient::where('id', $ingredient->id)
                ->where('outlet_id', $outletId)
                ->lockForUpdate()
                ->firstOrFail();

            $before = round((float) $locked->stock, 2);
            $type   = $data['movement_type'];

            if ($type === 'stock_in') {
                $qty   = round((float) $data['quantity'], 2);
                $after = round($before + $qty, 2);
                $dbType = 'stock_in';
            } elseif ($type === 'stock_out') {
                $qty   = round((float) $data['quantity'], 2);
                $after = round($before - $qty, 2);

                if ($after < 0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok keluar melebihi stok tersedia (' . Ingredient::formatQty($before) . ' ' . $locked->unit . ').',
                    ]);
                }

                $dbType = 'stock_out';
            } else {
                $after = round((float) $data['target_stock'], 2);
                if ($after < 0) {
                    throw ValidationException::withMessages([
                        'target_stock' => 'Stok hasil penyesuaian tidak boleh kurang dari 0.',
                    ]);
                }

                $qty    = round(abs($after - $before), 2);
                $dbType = $after < $before ? 'adjustment_out' : 'adjustment_in';
            }

            $locked->update(['stock' => $after]);

            IngredientStockMovement::create([
                'outlet_id'        => $outletId,
                'ingredient_id'    => $locked->id,
                'user_id'          => $user->id,
                'purchase_id'      => null,
                'purchase_item_id' => null,
                'movement_type'    => $dbType,
                'quantity'         => $qty,
                'stock_before'     => $before,
                'stock_after'      => $after,
                'notes'            => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);
        });

        return back()->with('success', 'Pergerakan stok untuk "' . $ingredient->name . '" berhasil dicatat.');
    }

    public function export(Request $request): StreamedResponse
    {
        $outletId = (int) auth()->user()->outlet_id;
        $rows = $this->filteredQuery($request, $outletId)->get();
        $filename = 'stok-bahan-baku-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Nama Bahan Baku',
                'Stok Saat Ini',
                'Minimum Stok',
                'Satuan',
                'Kedaluwarsa',
                'Status Kedaluwarsa',
                'Status Stok',
            ], ';');

            foreach ($rows as $item) {
                fputcsv($handle, [
                    $item->name,
                    $item->formatted_stock,
                    $item->formatted_min_stock,
                    $item->unit,
                    $item->formatted_expired_at,
                    $item->expiry_status_label,
                    $item->stock_status_label,
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ---------- helper ----------

    private function filteredQuery(Request $request, int $outletId)
    {
        $query = Ingredient::where('outlet_id', $outletId);

        if ($search = trim((string) $request->query('q'))) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($status = $request->query('stock_status')) {
            $query->byStockStatus($status);
        }

        if ($expiry = $request->query('expiry_status')) {
            $query->byExpiryStatus($expiry, 3);
        }

        return $query->orderBy('name');
    }

    private function authorizeIngredient(Ingredient $ingredient): void
    {
        abort_unless((int) $ingredient->outlet_id === (int) auth()->user()->outlet_id, 404);
    }

    private function validated(Request $request, ?Ingredient $ingredient, int $outletId): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ingredients', 'name')
                    ->where('outlet_id', $outletId)
                    ->ignore($ingredient?->id),
            ],
            'stock'      => ['required', 'numeric', 'min:0', 'max:1000000'],
            'min_stock'  => ['required', 'numeric', 'min:0', 'max:1000000'],
            'unit'       => ['required', 'string', 'max:50'],
            'expired_at' => ['nullable', 'date'],
        ], [
            'required'   => ':attribute wajib diisi.',
            'string'     => ':attribute tidak valid.',
            'numeric'    => ':attribute harus berupa angka.',
            'min'        => ':attribute minimal :min.',
            'max'        => ':attribute maksimal :max.',
            'date'       => ':attribute harus berupa tanggal yang valid.',
            'unique'     => ':attribute sudah terdaftar di cabang ini.',
        ], [
            'name'       => 'Nama bahan baku',
            'stock'      => 'Stok saat ini',
            'min_stock'  => 'Minimum stok',
            'unit'       => 'Satuan',
            'expired_at' => 'Tanggal kedaluwarsa',
        ]);

        $data['name']       = trim($data['name']);
        $data['unit']       = trim($data['unit']);
        $data['stock']      = round((float) $data['stock'], 2);
        $data['min_stock']  = round((float) $data['min_stock'], 2);
        $data['expired_at'] = $data['expired_at'] ?: null;

        return $data;
    }
}
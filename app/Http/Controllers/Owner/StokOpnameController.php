<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StokOpnameController extends Controller
{
    // Tipe movement yang sudah ada di enum database
    private const TYPE_IN = 'adjustment_in';
    private const TYPE_OUT = 'adjustment_out';

    // Awalan catatan untuk membedakan penyesuaian opname dari penyesuaian lain
    private const NOTE_PREFIX = 'Stok opname';

    private function outletId(): int
    {
        $id = auth()->user()->outlet_id;

        abort_if(!$id, 403, 'Akun belum terhubung dengan outlet.');

        return (int) $id;
    }

    // HALAMAN OPNAME
    public function index(): View
    {
        $ingredients = Ingredient::forOutlet($this->outletId())
            ->orderBy('name')->get();

        // old() dipakai agar hitungan tidak hilang bila validasi gagal
        $itemsData = $ingredients->map(function ($ingredient) {
            $old = old('physical.' . $ingredient->id);

            return [
                'id'       => $ingredient->id,
                'name'     => $ingredient->name,
                'unit'     => $ingredient->unit,
                'system'   => (float) $ingredient->stock,
                'physical' => ($old !== null && $old !== '') ? (float) $old : null,
            ];
        })->values();

        return view('owner.stok_opname.index', [
            'itemsData' => $itemsData,
        ]);
    }

    // RIWAYAT OPNAME
    public function history(Request $request): View
    {
        $outletId = $this->outletId();

        $monthInput = $request->query('month');

        $month = $monthInput &&
            preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput)
                ? Carbon::createFromFormat('!Y-m', $monthInput)
                : now()->startOfMonth();

        $movements = IngredientStockMovement::query()
            ->join('ingredients', 'ingredients.id', '=', 'ingredient_stock_movements.ingredient_id')
            ->leftJoin('users', 'users.id', '=', 'ingredient_stock_movements.user_id')
            ->where('ingredient_stock_movements.outlet_id', $outletId)
            ->whereIn('ingredient_stock_movements.movement_type', [self::TYPE_IN, self::TYPE_OUT])
            ->where('ingredient_stock_movements.notes', 'like', self::NOTE_PREFIX . '%')
            ->whereBetween('ingredient_stock_movements.created_at', [
                $month->copy()->startOfMonth(),
                $month->copy()->endOfMonth(),
            ])
            ->select(
                'ingredient_stock_movements.*',
                'ingredients.name as ingredient_name',
                'ingredients.unit as ingredient_unit',
                'users.name as user_name'
            )
            ->orderByDesc('ingredient_stock_movements.created_at')
            ->orderByDesc('ingredient_stock_movements.id')
            ->paginate(15)
            ->withQueryString();

        return view('owner.stok_opname.history', [
            'movements' => $movements,
            'month'     => $month,
        ]);
    }

    // SELESAIKAN OPNAME & SESUAIKAN STOK
    public function complete(Request $request): RedirectResponse
    {
        $outletId = $this->outletId();

        $data = $request->validate([
            'physical'   => ['required', 'array'],
            'physical.*' => ['nullable', 'numeric', 'min:0'],
            'notes'      => ['nullable', 'string', 'max:1000'],
        ], [
            'physical.required'  => 'Masukkan stok fisik bahan baku terlebih dahulu.',
            'physical.*.numeric' => 'Stok fisik harus berupa angka.',
            'physical.*.min'     => 'Stok fisik tidak boleh negatif.',
            'notes.max'          => 'Catatan maksimal 1000 karakter.',
        ]);

        $adjusted = DB::transaction(function () use ($request, $outletId, $data) {
            $ingredients = Ingredient::forOutlet($outletId)
                ->lockForUpdate()->get();

            if ($ingredients->isEmpty()) {
                throw ValidationException::withMessages([
                    'physical' => 'Belum ada bahan baku untuk dihitung.',
                ]);
            }

            // semua bahan wajib terisi
            foreach ($ingredients as $ingredient) {
                $value = $data['physical'][$ingredient->id] ?? null;

                if ($value === null || $value === '') {
                    throw ValidationException::withMessages([
                        'physical' => 'Lengkapi penghitungan semua bahan sebelum menyelesaikan opname.',
                    ]);
                }
            }

            $note = self::NOTE_PREFIX . ' ' . now()->format('d/m/Y H:i');

            if (!empty($data['notes'])) {
                $note .= ' — ' . trim($data['notes']);
            }

            $count = 0;

            foreach ($ingredients as $ingredient) {
                $before   = round((float) $ingredient->stock, 2);
                $physical = round((float) $data['physical'][$ingredient->id], 2);
                $diff     = round($physical - $before, 2);

                if (abs($diff) < 0.005) {
                    continue;
                }

                $ingredient->update(['stock' => $physical]);

                IngredientStockMovement::create([
                    'outlet_id'     => $outletId,
                    'ingredient_id' => $ingredient->id,
                    'user_id'       => $request->user()->id,
                    'movement_type' => $diff > 0 ? self::TYPE_IN : self::TYPE_OUT,
                    'quantity'      => abs($diff),
                    'stock_before'  => $before,
                    'stock_after'   => $physical,
                    'notes'         => $note,
                ]);

                $count++;
            }

            return $count;
        });

        return redirect()->route('owner.stok_opname.index')->with(
            'success',
            $adjusted > 0
                ? "Opname selesai. Stok {$adjusted} bahan telah disesuaikan."
                : 'Opname selesai. Semua stok sudah sesuai.'
        );
    }
}
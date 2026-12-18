<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class PembelianController extends Controller
{
    private function outletId(): int
    {
        $id = auth()->user()->outlet_id;

        abort_if(!$id, 403, 'Akun belum terhubung dengan outlet.');

        return (int) $id;
    }

    private function checkOutlet(Purchase $purchase): void
    {
        abort_unless($purchase->outlet_id == $this->outletId(), 404);
    }

    private function backToIndex(Purchase $purchase): RedirectResponse
    {
        return redirect()->route('owner.pembelian_stok.index', [
            'month' => $purchase->purchase_date->format('Y-m'),
            'purchase' => $purchase->id,
        ]);
    }

    private function formData(Purchase $purchase): array
    {
        $outletId = $this->outletId();

        return [
            'purchase' => $purchase,
            'suppliers' => Supplier::forOutlet($outletId)
                ->active()->orderBy('name')->get(),
            'ingredients' => Ingredient::forOutlet($outletId)
                ->orderBy('name')->get(),
        ];
    }

    // DAFTAR PEMBELIAN
    public function index(Request $request): View
    {
        $outletId = $this->outletId();

        $monthInput = $request->query('month');

        $month = $monthInput &&
            preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput)
                ? Carbon::createFromFormat('!Y-m', $monthInput)
                : now()->startOfMonth();

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $query = Purchase::forOutlet($outletId)
            ->betweenDates(
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString()
            );

        $purchases = (clone $query)
            ->with('supplier')
            ->when(
                isset(Purchase::STATUS_LABELS[$status]),
                fn($q) => $q->where('status', $status)
            )
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('purchase_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn($s) =>
                            $s->where('name', 'like', "%{$search}%")
                        );
                });
            })
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(6)
            ->withQueryString();

        $selected = Purchase::forOutlet($outletId)
            ->with(['supplier', 'creator', 'receiver', 'items'])
            ->find($request->integer('purchase'));

        $selected ??= $purchases->first();

        $selected?->loadMissing(['supplier', 'creator', 'receiver', 'items']);

        $counted = Purchase::COUNTED_STATUSES;

        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $stats = [
            'month_total' => (clone $query)
                ->counted()->sum('total'),

            'month_count' => (clone $query)
                ->whereIn('status', $counted)->count(),

            'week_total' => Purchase::forOutlet($outletId)
                ->counted()
                ->betweenDates(
                    $weekStart->toDateString(),
                    $weekEnd->toDateString()
                )->sum('total'),

            'week_count' => Purchase::forOutlet($outletId)
                ->counted()
                ->betweenDates(
                    $weekStart->toDateString(),
                    $weekEnd->toDateString()
                )->count(),

            'waiting_count' => Purchase::forOutlet($outletId)
                ->waiting()->count(),
        ];

        return view('owner.pembelian_stok.index', [
            'purchases' => $purchases,
            'selected' => $selected,
            'stats' => $stats,
            'statusOptions' => Purchase::STATUS_LABELS,
            'search' => $search,
            'status' => $status,
            'month' => $month,
            'monthLabel' => $month->copy()->locale('id')->translatedFormat('F Y'),
            'prevMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            'canGoNext' => $month->lt(now()->startOfMonth()),
        ]);
    }

    // FORM TAMBAH
    public function create(): View
    {
        $purchase = new Purchase([
            'purchase_date' => today(),
            'discount' => 0,
            'additional_cost' => 0,
        ]);

        $purchase->setRelation('items', collect());

        return view('owner.pembelian_stok.form', $this->formData($purchase));
    }

    // SIMPAN PEMBELIAN
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());
        $outletId = $this->outletId();
        $totals = $this->calculateTotals($data);

        $purchase = DB::transaction(function () use (
            $request, $data, $outletId, $totals
        ) {
            $supplier = $this->resolveSupplier($data, $outletId);

            $purchase = $this->createWithNumber([
                'outlet_id' => $outletId,
                'supplier_id' => $supplier->id,
                'created_by' => $request->user()->id,
                'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'status' => Purchase::STATUS_DRAFT,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'additional_cost' => $totals['additional_cost'],
                'total' => $totals['total'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($purchase, $data['items'], $outletId);

            return $purchase;
        });

        return $this->backToIndex($purchase)
            ->with('success', 'Pembelian berhasil disimpan.');
    }

    // FORM EDIT
    public function edit(Purchase $purchase): View|RedirectResponse
    {
        $this->checkOutlet($purchase);

        if (!$purchase->isEditable()) {
            return $this->backToIndex($purchase)
                ->with('error', 'Pembelian tidak dapat diedit.');
        }

        $purchase->load(['supplier', 'items']);

        return view('owner.pembelian_stok.form', $this->formData($purchase));
    }

    // UPDATE PEMBELIAN
    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        $this->checkOutlet($purchase);

        $data = $request->validate($this->rules(), $this->messages());
        $totals = $this->calculateTotals($data);

        $updated = DB::transaction(function () use ($purchase, $data, $totals) {
            $locked = Purchase::forOutlet($purchase->outlet_id)
                ->whereKey($purchase->id)
                ->lockForUpdate()->firstOrFail();

            if (!$locked->isEditable()) {
                return false;
            }

            $supplier = $this->resolveSupplier($data, $locked->outlet_id);

            $locked->update([
                'supplier_id' => $supplier->id,
                'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'additional_cost' => $totals['additional_cost'],
                'total' => $totals['total'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($locked, $data['items'], $locked->outlet_id);

            return true;
        });

        if (!$updated) {
            return $this->backToIndex($purchase)
                ->with('error', 'Pembelian sudah tidak dapat diedit.');
        }

        $purchase->refresh();

        return $this->backToIndex($purchase)
            ->with('success', 'Pembelian berhasil diperbarui.');
    }

    // KONFIRMASI PENERIMAAN STOK
    public function receive(Request $request, Purchase $purchase): RedirectResponse
    {
        $this->checkOutlet($purchase);

        $data = $request->validate([
            'received_date' => [
                'required', 'date', 'before_or_equal:today',
                'after_or_equal:' . $purchase->purchase_date->toDateString(),
            ],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $allReceived = DB::transaction(function () use ($request, $purchase, $data) {
            $locked = Purchase::forOutlet($purchase->outlet_id)
                ->whereKey($purchase->id)
                ->lockForUpdate()->firstOrFail();

            if (!$locked->isReceivable()) {
                throw ValidationException::withMessages([
                    'items' => 'Pembelian tidak dapat diterima.',
                ]);
            }

            $items = $locked->items()->lockForUpdate()->get();
            $received = false;

            foreach ($items as $item) {
                $qty = round((float) ($data['items'][$item->id] ?? 0), 2);
                $remaining = round(
                    (float) $item->quantity_ordered -
                    (float) $item->quantity_received, 2
                );

                if ($qty <= 0) {
                    continue;
                }

                if ($qty > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah {$item->ingredient_name} melebihi sisa pesanan.",
                    ]);
                }

                $ingredient = Ingredient::forOutlet($locked->outlet_id)
                    ->whereKey($item->ingredient_id)
                    ->lockForUpdate()->first();

                if (!$ingredient) {
                    throw ValidationException::withMessages([
                        'items' => "Bahan {$item->ingredient_name} tidak ditemukan.",
                    ]);
                }

                $before = (float) $ingredient->stock;
                $after = round($before + $qty, 2);

                $ingredient->update(['stock' => $after]);

                IngredientStockMovement::create([
                    'outlet_id' => $locked->outlet_id,
                    'ingredient_id' => $ingredient->id,
                    'user_id' => $request->user()->id,
                    'purchase_id' => $locked->id,
                    'purchase_item_id' => $item->id,
                    'movement_type' => IngredientStockMovement::TYPE_PURCHASE_IN,
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'notes' => "Penerimaan {$locked->purchase_number}",
                ]);

                $item->update([
                    'quantity_received' =>
                        (float) $item->quantity_received + $qty,
                ]);

                $received = true;
            }

            if (!$received) {
                throw ValidationException::withMessages([
                    'items' => 'Masukkan jumlah bahan yang diterima.',
                ]);
            }

            $allDone = $items->every(
                fn($item) =>
                    (float) $item->quantity_received >=
                    (float) $item->quantity_ordered
            );

            $locked->update([
                'status' => $allDone
                    ? Purchase::STATUS_RECEIVED
                    : Purchase::STATUS_PARTIAL,
                'received_by' => $request->user()->id,
                'received_at' => Carbon::parse($data['received_date']),
            ]);

            return $allDone;
        });

        return $this->backToIndex($purchase)->with(
            'success',
            $allReceived
                ? 'Semua bahan berhasil diterima dan stok telah diperbarui.'
                : 'Penerimaan sebagian berhasil dicatat.'
        );
    }

    // BATALKAN PEMBELIAN
    public function cancel(Purchase $purchase): RedirectResponse
    {
        $this->checkOutlet($purchase);

        $cancelled = DB::transaction(function () use ($purchase) {
            $locked = Purchase::forOutlet($purchase->outlet_id)
                ->whereKey($purchase->id)
                ->lockForUpdate()->firstOrFail();

            if (!$locked->isCancellable()) {
                return false;
            }

            $locked->update([
                'status' => Purchase::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

            return true;
        });

        return $this->backToIndex($purchase)->with(
            $cancelled ? 'success' : 'error',
            $cancelled
                ? 'Pembelian berhasil dibatalkan.'
                : 'Pembelian tidak dapat dibatalkan.'
        );
    }

    // VALIDASI INPUT
    private function rules(): array
    {
        $outletId = $this->outletId();

        return [
            'supplier_id' => [
                'required',
                function ($attribute, $value, $fail) use ($outletId) {
                    if ($value === 'new') {
                        return;
                    }

                    if (!ctype_digit((string) $value) ||
                        !Supplier::forOutlet($outletId)
                            ->active()->whereKey($value)->exists()) {
                        $fail('Supplier yang dipilih tidak valid.');
                    }
                },
            ],

            'new_supplier_name' => [
                'required_if:supplier_id,new', 'nullable', 'string', 'max:255'
            ],
            'new_supplier_phone' => ['nullable', 'string', 'max:30'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'additional_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.ingredient_name' => ['required', 'string', 'max:255'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    private function messages(): array
    {
        return [
            'supplier_id.required' => 'Pilih supplier terlebih dahulu.',
            'new_supplier_name.required_if' => 'Nama supplier wajib diisi.',
            'purchase_date.required' => 'Tanggal pembelian wajib diisi.',
            'purchase_date.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'items.required' => 'Tambahkan minimal satu bahan baku.',
            'items.min' => 'Tambahkan minimal satu bahan baku.',
            'items.*.ingredient_name.required' => 'Nama bahan wajib diisi.',
            'items.*.unit.required' => 'Satuan bahan wajib diisi.',
            'items.*.quantity.required' => 'Jumlah bahan wajib diisi.',
            'items.*.quantity.min' => 'Jumlah minimal 0,01.',
            'items.*.unit_price.required' => 'Harga satuan wajib diisi.',
        ];
    }

    // HITUNG TOTAL
    private function calculateTotals(array $data): array
    {
        $subtotal = collect($data['items'])->sum(
            fn($item) => round(
                (float) $item['quantity'] * (float) $item['unit_price'], 2
            )
        );

        $discount = (float) ($data['discount'] ?? 0);
        $additional = (float) ($data['additional_cost'] ?? 0);
        $total = round($subtotal - $discount + $additional, 2);

        if ($total < 0) {
            throw ValidationException::withMessages([
                'discount' => 'Diskon melebihi subtotal pembelian.',
            ]);
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'additional_cost' => $additional,
            'total' => $total,
        ];
    }

    // SUPPLIER
    private function resolveSupplier(array $data, int $outletId): Supplier
    {
        if ($data['supplier_id'] === 'new') {
            return Supplier::firstOrCreate(
                [
                    'outlet_id' => $outletId,
                    'name' => trim($data['new_supplier_name']),
                ],
                [
                    'phone' => $data['new_supplier_phone'] ?? null,
                    'is_active' => true,
                ]
            );
        }

        return Supplier::forOutlet($outletId)
            ->active()->findOrFail($data['supplier_id']);
    }

    // BAHAN BAKU
    private function resolveIngredient(
        int $outletId,
        string $name,
        string $unit
    ): Ingredient {
        $name = trim($name);
        $unit = trim($unit);

        $ingredient = Ingredient::forOutlet($outletId)
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->first();

        if ($ingredient) {
            if (Str::lower($ingredient->unit) !== Str::lower($unit)) {
                throw ValidationException::withMessages([
                    'items' => "Satuan {$name} tidak sesuai dengan master bahan baku.",
                ]);
            }

            return $ingredient;
        }

        return Ingredient::create([
            'outlet_id' => $outletId,
            'name' => $name,
            'unit' => $unit,
            'stock' => 0,
            'min_stock' => 0,
        ]);
    }

    // SIMPAN DETAIL PEMBELIAN
    private function syncItems(
        Purchase $purchase,
        array $rows,
        int $outletId
    ): void {
        $purchase->items()->delete();

        foreach ($rows as $row) {
            $ingredient = $this->resolveIngredient(
                $outletId,
                $row['ingredient_name'],
                $row['unit']
            );

            $qty = (float) $row['quantity'];
            $price = (float) $row['unit_price'];

            $purchase->items()->create([
                'ingredient_id' => $ingredient->id,
                'ingredient_name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'quantity_ordered' => $qty,
                'quantity_received' => 0,
                'unit_price' => $price,
                'subtotal' => round($qty * $price, 2),
            ]);
        }
    }

    // NOMOR PEMBELIAN
    private function createWithNumber(array $data): Purchase
    {
        $date = Carbon::parse($data['purchase_date']);

        for ($i = 0; $i < 5; $i++) {
            try {
                return Purchase::create(
                    $data + ['purchase_number' => $this->nextNumber($date)]
                );
            } catch (UniqueConstraintViolationException $e) {
                if ($i === 4) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor pembelian.');
    }

    private function nextNumber(Carbon $date): string
    {
        $prefix = 'PB-' . $date->format('ym') . '-';

        $last = Purchase::where('purchase_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('purchase_number');

        $next = $last
            ? (int) Str::afterLast($last, '-') + 1
            : 1;

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientStockMovement extends Model
{
    public const TYPE_PURCHASE_IN = 'purchase_in';
    public const TYPE_SALE_OUT = 'sale_out';
    public const TYPE_ADJUSTMENT_IN = 'adjustment_in';
    public const TYPE_ADJUSTMENT_OUT = 'adjustment_out';
    public const TYPE_PURCHASE_RETURN = 'purchase_return';

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
        'stock_before' => 'float',
        'stock_after' => 'float',
    ];

    /**
     * Relasi ke outlet.
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Relasi ke bahan baku.
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /**
     * Relasi ke pembelian stok.
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * Relasi ke detail pembelian.
     */
    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    /**
     * Relasi ke user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Label jenis pergerakan stok.
     */
    public function getMovementLabelAttribute(): string
    {
        return match ($this->movement_type) {
            'purchase_in', 'stock_in', 'adjustment_in' => 'Stok Masuk',
            'sale_out', 'stock_out', 'adjustment_out' => 'Stok Keluar',
            'adjustment' => 'Penyesuaian Stok',
            'purchase_return' => 'Retur Pembelian',
            default => $this->movement_type,
        };
    }

    /**
     * Menentukan apakah pergerakan stok bersifat positif.
     */
    public function getIsPositiveAttribute(): bool
    {
        return in_array($this->movement_type, [
            'purchase_in',
            'stock_in',
            'adjustment_in',
        ], true) || (float) $this->stock_after >= (float) $this->stock_before;
    }

    /**
     * Format jumlah stok.
     */
    public function getFormattedQuantityAttribute(): string
    {
        return Ingredient::formatQty($this->quantity);
    }

    /**
     * Format stok sebelum perubahan.
     */
    public function getFormattedStockBeforeAttribute(): string
    {
        return Ingredient::formatQty($this->stock_before);
    }

    /**
     * Format stok setelah perubahan.
     */
    public function getFormattedStockAfterAttribute(): string
    {
        return Ingredient::formatQty($this->stock_after);
    }
}

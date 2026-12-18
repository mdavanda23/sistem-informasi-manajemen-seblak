<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngredientStockMovement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity'     => 'float',
        'stock_before' => 'float',
        'stock_after'  => 'float',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getMovementLabelAttribute(): string
    {
        return match ($this->movement_type) {
            'purchase_in', 'stock_in', 'adjustment_in'   => 'Stok Masuk',
            'stock_out', 'adjustment_out'                => 'Stok Keluar',
            'adjustment'                                   => 'Penyesuaian Stok',
            default                                        => $this->movement_type,
        };
    }

    public function getIsPositiveAttribute(): bool
    {
        return in_array($this->movement_type, ['purchase_in', 'stock_in', 'adjustment_in'], true)
            || (float) $this->stock_after >= (float) $this->stock_before;
    }

    public function getFormattedQuantityAttribute(): string
    {
        return Ingredient::formatQty($this->quantity);
    }

    public function getFormattedStockBeforeAttribute(): string
    {
        return Ingredient::formatQty($this->stock_before);
    }

    public function getFormattedStockAfterAttribute(): string
    {
        return Ingredient::formatQty($this->stock_after);
    }
}
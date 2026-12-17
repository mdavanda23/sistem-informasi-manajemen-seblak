<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catatan: jika model Ingredient sudah kamu buat di fitur Bahan Baku,
 * cukup pastikan relasi movements() & purchaseItems() serta scopeForOutlet() ada.
 */
class Ingredient extends Model
{
    protected $fillable = [
        'outlet_id',
        'name',
        'unit',
        'stock',
        'min_stock',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'decimal:2',
            'min_stock' => 'decimal:2',
        ];
    }

    public function scopeForOutlet(Builder $query, int $outletId): Builder
    {
        return $query->where('outlet_id', $outletId);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(IngredientStockMovement::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
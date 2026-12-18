<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $guarded = [];

    protected $casts = [
        'stock'      => 'float',
        'min_stock'  => 'float',
        'expired_at' => 'date',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function scopeForOutlet(Builder $query, int $outletId): Builder
    {
        return $query->where('outlet_id', $outletId);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(IngredientStockMovement::class);
    }

    public function movements(): HasMany
    {
        return $this->stockMovements();
    }

    public function menuIngredients(): HasMany
    {
        return $this->hasMany(MenuIngredient::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function getStockStatusKeyAttribute(): string
    {
        $stock    = (float) $this->stock;
        $minStock = (float) $this->min_stock;

        if ($stock <= 0 || ($minStock > 0 && $stock < ($minStock * 0.5))) {
            return 'critical';
        }

        if ($stock <= $minStock) {
            return 'low';
        }

        return 'safe';
    }

    public function getStockStatusLabelAttribute(): string
    {
        return match ($this->stock_status_key) {
            'critical' => 'Kritis',
            'low'      => 'Menipis',
            default    => 'Aman',
        };
    }

    public function getExpiryStatusKeyAttribute(): string
    {
        if (! $this->expired_at) {
            return 'unset';
        }

        $today = Carbon::today();
        $exp   = Carbon::parse($this->expired_at)->startOfDay();
        $limit = $today->copy()->addDays(3);

        if ($exp->lt($today)) {
            return 'expired';
        }

        if ($exp->lte($limit)) {
            return 'expiring_soon';
        }

        return 'safe';
    }

    public function getExpiryStatusLabelAttribute(): string
    {
        return match ($this->expiry_status_key) {
            'expired'       => 'Kedaluwarsa',
            'expiring_soon' => 'Mendekati Kedaluwarsa',
            'safe'          => 'Aman',
            default         => 'Belum diatur',
        };
    }

    public function getFormattedExpiredAtAttribute(): string
    {
        if (! $this->expired_at) {
            return 'Belum diatur';
        }

        return Carbon::parse($this->expired_at)->translatedFormat('d M Y');
    }

    public function scopeLowOrCriticalStock($query)
    {
        return $query->where(function ($q) {
            $q->where('stock', '<=', 0)
                ->orWhereColumn('stock', '<=', 'min_stock');
        });
    }

    public function scopeExpiringSoonOrExpired($query, int $days = 3)
    {
        $today = Carbon::today()->toDateString();
        $limit = Carbon::today()->addDays($days)->toDateString();

        return $query->whereNotNull('expired_at')
            ->whereDate('expired_at', '<=', $limit)
            ->where(function ($q) use ($today) {
                $q->whereDate('expired_at', '>=', $today)
                    ->orWhereDate('expired_at', '<', $today);
            });
    }

    public function scopeByStockStatus($query, ?string $status)
    {
        return match ($status) {
            'critical' => $query->where(function ($q) {
                $q->where('stock', '<=', 0)
                    ->orWhere(function ($sub) {
                        $sub->where('min_stock', '>', 0)
                            ->whereRaw('stock < (min_stock * 0.5)');
                    });
            }),
            'low' => $query->where('stock', '>', 0)
                ->whereColumn('stock', '<=', 'min_stock')
                ->where(function ($sub) {
                    $sub->where('min_stock', '<=', 0)
                        ->orWhereRaw('stock >= (min_stock * 0.5)');
                }),
            'safe' => $query->where('stock', '>', 0)
                ->where(function ($q) {
                    $q->where('min_stock', '<=', 0)
                        ->orWhereRaw('stock >= (min_stock * 0.5)');
                })
                ->whereColumn('stock', '>', 'min_stock'),
            default => $query,
        };
    }

    public function scopeByExpiryStatus($query, ?string $status, int $days = 3)
    {
        $today = Carbon::today()->toDateString();
        $limit = Carbon::today()->addDays($days)->toDateString();

        return match ($status) {
            'expired'       => $query->whereNotNull('expired_at')->whereDate('expired_at', '<', $today),
            'expiring_soon' => $query->whereNotNull('expired_at')->whereBetween('expired_at', [$today, $limit]),
            'safe'          => $query->whereNotNull('expired_at')->whereDate('expired_at', '>', $limit),
            'unset'         => $query->whereNull('expired_at'),
            default         => $query,
        };
    }

    public static function formatQty(float|int|string $value): string
    {
        $num = round((float) $value, 2);

        if (fmod($num, 1.0) === 0.0) {
            return number_format($num, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
    }

    public function getFormattedStockAttribute(): string
    {
        return self::formatQty($this->stock);
    }

    public function getFormattedMinStockAttribute(): string
    {
        return self::formatQty($this->min_stock);
    }

    public function toForm(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'unit'       => $this->unit,
            'stock'      => (float) $this->stock,
            'min_stock'  => (float) $this->min_stock,
            'expired_at' => $this->expired_at ? Carbon::parse($this->expired_at)->format('Y-m-d') : '',
        ];
    }
}
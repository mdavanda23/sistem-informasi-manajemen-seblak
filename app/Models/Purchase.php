<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_PARTIAL = 'partially_received';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PENDING => 'Dipesan',
        self::STATUS_PARTIAL => 'Sebagian diterima',
        self::STATUS_RECEIVED => 'Diterima',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /** Status yang biayanya dihitung ke total pembelian (draf & batal tidak dihitung). */
    public const COUNTED_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PARTIAL,
        self::STATUS_RECEIVED,
    ];

    /** Status yang masih menunggu barang datang. */
    public const WAITING_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_PARTIAL,
    ];

    protected $fillable = [
        'outlet_id',
        'supplier_id',
        'created_by',
        'received_by',
        'purchase_number',
        'supplier_invoice_number',
        'purchase_date',
        'status',
        'subtotal',
        'discount',
        'additional_cost',
        'total',
        'notes',
        'received_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'additional_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ----------------------------------------------------------------*/

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(IngredientStockMovement::class);
    }

    /* ------------------------------------------------------------------
     | Scope
     * ----------------------------------------------------------------*/

    public function scopeForOutlet(Builder $query, int $outletId): Builder
    {
        return $query->where('outlet_id', $outletId);
    }

    public function scopeCounted(Builder $query): Builder
    {
        return $query->whereIn('status', self::COUNTED_STATUSES);
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->whereIn('status', self::WAITING_STATUSES);
    }

    public function scopeBetweenDates(Builder $query, $from, $to): Builder
    {
        return $query->whereBetween('purchase_date', [$from, $to]);
    }

    /* ------------------------------------------------------------------
     | Status helper
     * ----------------------------------------------------------------*/

    protected function statusLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => self::STATUS_LABELS[$this->status] ?? $this->status,
        );
    }

    /** Boleh diedit selama stok belum bertambah. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PENDING], true);
    }

    /** Boleh dibatalkan selama belum ada barang yang diterima. */
    public function isCancellable(): bool
    {
        return $this->isEditable();
    }

    /** Masih bisa dikonfirmasi penerimaannya (termasuk sisa dari penerimaan sebagian). */
    public function isReceivable(): bool
    {
        return in_array($this->status, self::WAITING_STATUSES, true);
    }

    /* ------------------------------------------------------------------
     | Format tampilan
     * ----------------------------------------------------------------*/

    /** 208000 -> "Rp208.000" */
    public static function rupiah(int|float|string|null $amount): string
    {
        $value = (float) $amount;
        $decimals = fmod($value, 1.0) == 0.0 ? 0 : 2;

        return 'Rp' . number_format($value, $decimals, ',', '.');
    }

    /** 3.00 -> "3", 2.50 -> "2,5" */
    public static function qty(int|float|string|null $quantity): string
    {
        return rtrim(rtrim(number_format((float) $quantity, 2, ',', '.'), '0'), ',');
    }

    /** "25 Okt 2026" */
    public function getDateLabelAttribute(): string
    {
        return $this->purchase_date->copy()->locale('id')->translatedFormat('d M Y');
    }
}
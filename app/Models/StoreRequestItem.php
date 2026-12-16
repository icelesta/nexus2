<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class StoreRequestItem extends Model
{
    use SoftDeletes;

    protected $table = 'store_request_items';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'uuid',
        'store_request_id',

        'item_id',
        'uom_id',

        'request_qty',
        'average_price_snapshot',
        'total_amount',
        'available_qty_snapshot',
        'qty_on_hand_snapshot',
        'issued_qty',

        'allocation_journal_coa_id',
        'allocation_journal_is_default',

        'remarks',

        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $item): void {
            if (empty($item->uuid)) {
                $item->uuid = (string) Str::uuid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'store_request_id' => 'integer',
            'item_id' => 'integer',
            'uom_id' => 'integer',
            'allocation_journal_coa_id' => 'integer',
            'allocation_journal_is_default' => 'boolean',

            'request_qty' => 'decimal:4',
            'average_price_snapshot' => 'decimal:4',
            'total_amount' => 'decimal:4',
            'available_qty_snapshot' => 'decimal:4',
            'qty_on_hand_snapshot' => 'decimal:4',
            'issued_qty' => 'decimal:4',

            'created_by' => 'integer',
            'updated_by' => 'integer',
            'deleted_by' => 'integer',

            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function storeRequest(): BelongsTo
    {
        return $this->belongsTo(
            StoreRequest::class,
            'store_request_id'
        );
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(
            Item::class,
            'item_id'
        );
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(
            Uom::class,
            'uom_id'
        );
    }

    public function allocationJournalCoa(): BelongsTo
    {
        return $this->belongsTo(
            ChartOfAccount::class,
            'allocation_journal_coa_id'
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'deleted_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForStoreRequest(
        Builder $query,
        int $storeRequestId
    ): Builder {
        return $query->where(
            'store_request_id',
            $storeRequestId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Quantity Helpers
    |--------------------------------------------------------------------------
    */

    public function getOutstandingQtyAttribute(): float
    {
        return round(
            max(
                0,
                (float) $this->request_qty
                    - (float) $this->issued_qty
            ),
            4
        );
    }

    public function hasOutstandingQty(): bool
    {
        return $this->outstanding_qty > 0;
    }

    public function isFullyIssued(): bool
    {
        return $this->outstanding_qty <= 0;
    }
}
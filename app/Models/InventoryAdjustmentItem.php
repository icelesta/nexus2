<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InventoryAdjustmentItem extends Model
{
    protected $table = 'inventory_adjustment_items';

    /*
    |--------------------------------------------------------------------------
    | Adjustment Type
    |--------------------------------------------------------------------------
    */

    public const TYPE_INCREASE = 'INCREASE';
    public const TYPE_DECREASE = 'DECREASE';

    /*
    |--------------------------------------------------------------------------
    | Valuation Method
    |--------------------------------------------------------------------------
    */

    public const VALUATION_MANUAL_COST = 'MANUAL_COST';
    public const VALUATION_LATEST_AVERAGE_COST = 'LATEST_AVERAGE_COST';
    public const VALUATION_AVERAGE_COST = 'AVERAGE_COST';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'inventory_adjustment_id',
        'item_id',
        'uom_id',
        'adjustment_type',
        'allocation_journal_coa_id',
        'quantity',
        'valuation_method',
        'unit_cost',
        'total_cost',
        'avg_cost_before',
        'avg_cost_after',
        'qty_before',
        'qty_after',
        'remarks',
        'created_by',
        'updated_by',
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'inventory_adjustment_id' => 'integer',
            'allocation_journal_coa_id' => 'integer',
            'item_id' => 'integer',
            'uom_id' => 'integer',

            'quantity' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:4',

            'avg_cost_before' => 'decimal:4',
            'avg_cost_after' => 'decimal:4',

            'qty_before' => 'decimal:4',
            'qty_after' => 'decimal:4',

            'created_by' => 'integer',
            'updated_by' => 'integer',

            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function inventoryAdjustment(): BelongsTo
    {
        return $this->belongsTo(
            InventoryAdjustment::class,
            'inventory_adjustment_id'
        );
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class);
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
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function stockMovement(): HasOne
    {
        return $this->hasOne(
            InventoryStockMovement::class,
            'inventory_adjustment_item_id',
            'id'
        );
    }
}
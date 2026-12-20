<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAdjustmentAudit extends Model
{
    protected $table = 'inventory_adjustment_audits';

    public const UPDATED_AT = null;

    /*
    |--------------------------------------------------------------------------
    | Audit Events
    |--------------------------------------------------------------------------
    */

    public const EVENT_CREATED = 'CREATED';
    public const EVENT_UPDATED = 'UPDATED';
    public const EVENT_SUBMITTED = 'SUBMITTED';
    public const EVENT_APPROVED = 'APPROVED';
    public const EVENT_REJECTED = 'REJECTED';
    public const EVENT_POSTED = 'POSTED';
    public const EVENT_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'inventory_adjustment_id',
        'inventory_adjustment_item_id',
        'event_type',
        'field_name',
        'old_value',
        'new_value',
        'reason',
        'metadata',
        'user_id',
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
            'inventory_adjustment_item_id' => 'integer',
            'user_id' => 'integer',

            'metadata' => 'array',

            'created_at' => 'datetime',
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

    public function inventoryAdjustmentItem(): BelongsTo
    {
        return $this->belongsTo(
            InventoryAdjustmentItem::class,
            'inventory_adjustment_item_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
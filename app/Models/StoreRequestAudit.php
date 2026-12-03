<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreRequestAudit extends Model
{
    protected $table = 'store_request_audits';

    /**
     * Audit records use created_at only.
     */
    public const UPDATED_AT = null;

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'store_request_id',
        'store_request_item_id',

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
            'store_request_id' => 'integer',
            'store_request_item_id' => 'integer',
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

    public function storeRequest(): BelongsTo
    {
        return $this->belongsTo(
            StoreRequest::class,
            'store_request_id'
        );
    }

    public function storeRequestItem(): BelongsTo
    {
        return $this->belongsTo(
            StoreRequestItem::class,
            'store_request_item_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }
}
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GoodsIssueItem extends Model
{
    protected $table = 'goods_issue_items';

    protected $fillable = [
        'uuid',
        'goods_issue_id',
        'store_request_item_id',
        'item_id',
        'uom_id',
        'issue_qty',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'goods_issue_id' => 'integer',
            'store_request_item_id' => 'integer',
            'item_id' => 'integer',
            'uom_id' => 'integer',
            'issue_qty' => 'decimal:4',
            'created_by' => 'integer',
            'updated_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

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
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function goodsIssue(): BelongsTo
    {
        return $this->belongsTo(
            GoodsIssue::class,
            'goods_issue_id'
        );
    }

    public function storeRequestItem(): BelongsTo
    {
        return $this->belongsTo(
            StoreRequestItem::class,
            'store_request_item_id'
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
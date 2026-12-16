<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsIssueAudit extends Model
{
    protected $table = 'goods_issue_audits';

    public const UPDATED_AT = null;

    protected $fillable = [
        'goods_issue_id',
        'goods_issue_item_id',
        'event_type',
        'field_name',
        'old_value',
        'new_value',
        'reason',
        'metadata',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'goods_issue_id' => 'integer',
            'goods_issue_item_id' => 'integer',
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

    public function goodsIssue(): BelongsTo
    {
        return $this->belongsTo(
            GoodsIssue::class,
            'goods_issue_id'
        );
    }

    public function goodsIssueItem(): BelongsTo
    {
        return $this->belongsTo(
            GoodsIssueItem::class,
            'goods_issue_item_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
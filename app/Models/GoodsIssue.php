<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GoodsIssue extends Model
{
    protected $table = 'goods_issues';

    /*
    |--------------------------------------------------------------------------
    | Workflow Status
    |--------------------------------------------------------------------------
    */

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_AWAITING_RECEIPT = 'AWAITING_RECEIPT';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_CANCELLED = 'CANCELLED';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'uuid',
        'gi_no',

        'company_id',
        'department_id',
        'warehouse_id',
        'store_request_id',

        'gi_date',
        'status',
        'remarks',

        'qr_token_hash',
        'qr_code_path',
        'qr_generated_at',        

        'recipient_name',
        'recipient_identifier',
        'recipient_signature_path',
        'recipient_signature_sha256',
        'receipt_confirmed_at',        

        'completed_by',
        'completed_at',

        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',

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
            'company_id' => 'integer',
            'department_id' => 'integer',
            'warehouse_id' => 'integer',
            'store_request_id' => 'integer',

            'completed_by' => 'integer',
            'completed_at' => 'datetime',

            'qr_generated_at' => 'datetime',
            'receipt_confirmed_at' => 'datetime',            

            'cancelled_by' => 'integer',
            'cancelled_at' => 'datetime',

            'created_by' => 'integer',
            'updated_by' => 'integer',

            'gi_date' => 'date',

            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Model Events
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (self $goodsIssue): void {
            if (empty($goodsIssue->uuid)) {
                $goodsIssue->uuid = (string) Str::uuid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function storeRequest(): BelongsTo
    {
        return $this->belongsTo(
            StoreRequest::class,
            'store_request_id'
        );
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            GoodsIssueItem::class,
            'goods_issue_id'
        );
    }

    public function audits(): HasMany
    {
        return $this->hasMany(
            GoodsIssueAudit::class,
            'goods_issue_id'
        )->orderBy('created_at');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(
            InventoryStockMovement::class,
            'goods_issue_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeAwaitingReceipt(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_AWAITING_RECEIPT
        );
    }    

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /*
    |--------------------------------------------------------------------------
    | Workflow Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isAwaitingReceipt(): bool
    {
        return $this->status === self::STATUS_AWAITING_RECEIPT;
    }

    public function canGenerateQr(): bool
    {
        return $this->isDraft()
            && $this->items()->exists();
    }

    public function canConfirmReceipt(): bool
    {
        return $this->isAwaitingReceipt()
            && filled($this->qr_token_hash)
            && $this->receipt_confirmed_at === null;
    }    

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function canEdit(): bool
    {
        return $this->isDraft();
    }

    public function canComplete(): bool
    {
        return $this->isDraft();
    }

    public function canCancel(): bool
    {
        return $this->isDraft();
    }
}
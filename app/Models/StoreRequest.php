<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreRequest extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'store_requests';

    /*
    |--------------------------------------------------------------------------
    | Workflow Status
    |--------------------------------------------------------------------------
    */

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_WAITING_APPROVAL = 'WAITING APPROVAL';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_PARTIALLY_ISSUED = 'PARTIALLY ISSUED';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_CANCELLED = 'CANCELLED';

    /*
    |--------------------------------------------------------------------------
    | Priority
    |--------------------------------------------------------------------------
    */

    public const PRIORITY_NORMAL = 'NORMAL';

    public const PRIORITY_URGENT = 'URGENT';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'uuid',
        'sr_no',

        'company_id',
        'department_id',
        'warehouse_id',
        'allocation_journal_coa_id',

        'sr_date',
        'required_date',
        'requester_id',

        'priority',
        'purpose',
        'status',

        'submitted_by',
        'submitted_at',
        'approved_at',

        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',

        'created_by',
        'updated_by',
        'deleted_by',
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
            'allocation_journal_coa_id' => 'integer',
            'requester_id' => 'integer',

            'submitted_by' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',

            'cancelled_by' => 'integer',
            'cancelled_at' => 'datetime',

            'created_by' => 'integer',
            'updated_by' => 'integer',
            'deleted_by' => 'integer',

            'sr_date' => 'date',
            'required_date' => 'date',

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

    public function allocationJournalCoa(): BelongsTo
    {
        return $this->belongsTo(
            ChartOfAccount::class,
            'allocation_journal_coa_id'
        );
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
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

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            StoreRequestItem::class,
            'store_request_id'
        );
    }

    public function audits(): HasMany
    {
        return $this->hasMany(
            StoreRequestAudit::class,
            'store_request_id'
        )->orderBy('created_at');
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

    public function scopeWaitingApproval(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_WAITING_APPROVAL
        );
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePartiallyIssued(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_PARTIALLY_ISSUED
        );
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isWaitingApproval(): bool
    {
        return $this->status === self::STATUS_WAITING_APPROVAL;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPartiallyIssued(): bool
    {
        return $this->status === self::STATUS_PARTIALLY_ISSUED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Only DRAFT Store Requests may be edited.
     */
    public function canEdit(): bool
    {
        return $this->isDraft();
    }

    /**
     * Only DRAFT Store Requests may be deleted.
     */
    public function canDelete(): bool
    {
        return $this->isDraft();
    }

    /**
     * Determine whether any quantity has been issued.
     */
    public function hasIssuedQuantity(): bool
    {
        return $this->items()
            ->where('issued_qty', '>', 0)
            ->exists();
    }


    /**
     * Determine whether the Store Request can be cancelled.
     *
     * WAITING_APPROVAL and APPROVED must not have issued quantities.
     * PARTIALLY_ISSUED must have issued quantities but still have
     * outstanding requested quantities.
     */
    public function canCancel(): bool
    {
        $quantities = $this->items()
            ->selectRaw('
                COALESCE(SUM(request_qty), 0) AS requested_total,
                COALESCE(SUM(issued_qty), 0) AS issued_total
            ')
            ->first();

        $requestedTotal = (float) ($quantities?->requested_total ?? 0);
        $issuedTotal = (float) ($quantities?->issued_total ?? 0);

        $epsilon = 0.0000001;

        return match ($this->status) {
            self::STATUS_WAITING_APPROVAL,
            self::STATUS_APPROVED => $issuedTotal <= $epsilon,

            self::STATUS_PARTIALLY_ISSUED =>
                $issuedTotal > $epsilon
                && $issuedTotal < ($requestedTotal - $epsilon),

            default => false,
        };
    }

}
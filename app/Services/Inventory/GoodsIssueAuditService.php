<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\GoodsIssue;
use App\Models\GoodsIssueAudit;
use App\Models\GoodsIssueItem;
use Illuminate\Support\Facades\Auth;
use JsonException;

class GoodsIssueAuditService
{
    /**
     * Record an immutable Goods Issue audit event.
     *
     * @throws JsonException
     */
    public function record(
        GoodsIssue $goodsIssue,
        string $eventType,
        ?GoodsIssueItem $item = null,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $fieldName = null,
        ?string $reason = null,
        ?array $metadata = null,
        ?int $actorId = null
    ): GoodsIssueAudit {
        return GoodsIssueAudit::create([
            'goods_issue_id' => $goodsIssue->id,
            'goods_issue_item_id' => $item?->id,
            'event_type' => $eventType,
            'field_name' => $fieldName,

            'old_value' => $oldValue !== null
                ? json_encode($oldValue, JSON_THROW_ON_ERROR)
                : null,

            'new_value' => $newValue !== null
                ? json_encode($newValue, JSON_THROW_ON_ERROR)
                : null,

            'reason' => $reason,
            'metadata' => $metadata,
            'user_id' => $actorId ?? Auth::id(),
        ]);
    }
}
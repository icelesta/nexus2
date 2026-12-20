<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\InventoryAdjustment;
use App\Models\InventoryAdjustmentAudit;
use App\Models\InventoryAdjustmentItem;
use Illuminate\Support\Facades\Auth;
use JsonException;

class InventoryAdjustmentAuditService
{
    /**
     * Record an immutable Inventory Adjustment audit event.
     *
     * @throws JsonException
     */
    public function record(
        InventoryAdjustment $adjustment,
        string $eventType,
        ?InventoryAdjustmentItem $item = null,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $fieldName = null,
        ?string $reason = null,
        ?array $metadata = null,
        ?int $actorId = null,
    ): InventoryAdjustmentAudit {
        return InventoryAdjustmentAudit::create([
            'inventory_adjustment_id' => $adjustment->id,
            'inventory_adjustment_item_id' => $item?->id,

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
            'created_at' => now(),
        ]);
    }
}

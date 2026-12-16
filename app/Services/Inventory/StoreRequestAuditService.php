<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\StoreRequest;
use App\Models\StoreRequestAudit;
use App\Models\StoreRequestItem;

class StoreRequestAuditService
{
    /**
     * Record an immutable Store Request audit event.
     *
     * @param array<string, mixed>|null $oldValue
     * @param array<string, mixed>|null $newValue
     * @param array<string, mixed>|null $metadata
     */
    public function record(
        StoreRequest $storeRequest,
        string $eventType,
        ?StoreRequestItem $item = null,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $fieldName = null,
        ?string $reason = null,
        ?array $metadata = null,
        ?int $actorId = null
    ): StoreRequestAudit {
        return StoreRequestAudit::create([
            'store_request_id' => $storeRequest->id,
            'store_request_item_id' => $item?->id,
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
            'user_id' => $actorId ?? auth()->id(),
        ]);
    }
}
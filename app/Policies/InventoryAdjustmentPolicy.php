<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\InventoryAdjustment;
use App\Models\User;
use App\Services\Inventory\InventoryAdjustmentAccessService;

class InventoryAdjustmentPolicy
{
    /**
     * Super Administrator bypass.
     *
     * Operational Warehouse/Branch checks
     * remain enforced inside the service.
     */
    public function before(
        User $user,
        string $ability,
    ): ?bool {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:InventoryAdjustment');
    }

    public function view(
        User $user,
        InventoryAdjustment $model,
    ): bool {
        return $user->can('View:InventoryAdjustment')
            && app(InventoryAdjustmentAccessService::class)
                ->canAccessAdjustment($model, $user);
    }

    public function create(User $user): bool
    {
        return $user->is_active
            && $user->can('Create:InventoryAdjustment');
    }

    public function update(
        User $user,
        InventoryAdjustment $model,
    ): bool {
        return $user->can('Update:InventoryAdjustment')
            && $model->canEdit()
            && app(InventoryAdjustmentAccessService::class)
                ->canAccessAdjustment($model, $user);
    }

    public function submit(
        User $user,
        InventoryAdjustment $model,
    ): bool {
        return $user->can('Submit:InventoryAdjustment')
            && $model->canSubmit()
            && app(InventoryAdjustmentAccessService::class)
                ->canAccessAdjustment($model, $user);
    }

    public function cancel(
        User $user,
        InventoryAdjustment $model,
    ): bool {
        return $user->can('Cancel:InventoryAdjustment')
            && $model->canCancel()
            && app(InventoryAdjustmentAccessService::class)
                ->canAccessAdjustment($model, $user);
    }
}
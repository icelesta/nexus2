<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\InventoryAdjustment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class InventoryAdjustmentAccessService
{
    /**
     * Apply visibility rules.
     *
     * Historical records remain visible even when
     * Warehouse or Branch is inactive.
     */
    public function applyVisibility(
        Builder $query,
        User $user,
    ): Builder {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        if (
            ! $user->is_active
            || ! $user->company_id
            || ! $user->branch_id
        ) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where(
                'inventory_adjustments.company_id',
                $user->company_id,
            )
            ->whereHas(
                'warehouse',
                function (Builder $warehouseQuery) use ($user): void {
                    $warehouseQuery
                        ->where(
                            'warehouses.company_id',
                            $user->company_id,
                        )
                        ->where(
                            'warehouses.branch_id',
                            $user->branch_id,
                        )
                        ->whereHas(
                            'branch',
                            fn (Builder $branchQuery) =>
                                $branchQuery->where(
                                    'branches.company_id',
                                    $user->company_id,
                                ),
                        );
                },
            );
    }

    /**
     * Check organizational access to an Adjustment.
     *
     * Inactive locations are allowed for historical viewing.
     */
    public function canAccessAdjustment(
        InventoryAdjustment $adjustment,
        User $user,
    ): bool {
        $warehouse = $adjustment->warehouse;
        $branch = $warehouse?->branch;

        if (! $warehouse || ! $branch) {
            return false;
        }

        if (
            (int) $adjustment->company_id
                !== (int) $warehouse->company_id
            || (int) $warehouse->company_id
                !== (int) $branch->company_id
            || (int) $warehouse->branch_id
                !== (int) $branch->getKey()
        ) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->is_active
            && $user->company_id !== null
            && $user->branch_id !== null
            && (int) $user->company_id
                === (int) $adjustment->company_id
            && (int) $user->company_id
                === (int) $warehouse->company_id
            && (int) $user->branch_id
                === (int) $warehouse->branch_id;
    }

    /**
     * Check whether an Adjustment can be operated.
     *
     * New operations always require active Warehouse
     * and Branch, including for Super Administrators.
     */
    public function canOperateAdjustment(
        InventoryAdjustment $adjustment,
        User $user,
    ): bool {
        $warehouse = $adjustment->warehouse;
        $branch = $warehouse?->branch;

        if (
            ! $warehouse
            || ! $branch
            || ! $warehouse->is_active
            || ! $branch->is_active
        ) {
            return false;
        }

        return $this->canAccessAdjustment(
            $adjustment,
            $user,
        );
    }
}

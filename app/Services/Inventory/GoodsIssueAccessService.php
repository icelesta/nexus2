<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\GoodsIssue;
use App\Models\StoreRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class GoodsIssueAccessService
{
    /**
     * Apply Goods Issue visibility rules.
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
                'goods_issues.company_id',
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
            )
            ->whereHas(
                'storeRequest',
                function (Builder $srQuery): void {
                    $srQuery
                        ->whereColumn(
                            'store_requests.company_id',
                            'goods_issues.company_id',
                        )
                        ->whereColumn(
                            'store_requests.warehouse_id',
                            'goods_issues.warehouse_id',
                        )
                        ->whereColumn(
                            'store_requests.department_id',
                            'goods_issues.department_id',
                        );
                },
            );
    }

    /**
     * Check access to the source Store Request.
     *
     * This method does not require an active Warehouse
     * or Branch because it checks organizational access.
     */
    public function canAccessStoreRequest(
        StoreRequest $storeRequest,
        User $user,
    ): bool {
        $warehouse = $storeRequest->warehouse;
        $branch = $warehouse?->branch;

        if (! $warehouse || ! $branch) {
            return false;
        }

        if (
            (int) $storeRequest->company_id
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
                === (int) $storeRequest->company_id
            && (int) $user->company_id
                === (int) $warehouse->company_id
            && (int) $user->branch_id
                === (int) $warehouse->branch_id;
    }

    /**
     * Check whether a Store Request can be used
     * for a new Goods Issue operation.
     *
     * Active Warehouse and Branch are mandatory,
     * including for Super Administrators.
     */
    public function canOperateStoreRequest(
        StoreRequest $storeRequest,
        User $user,
    ): bool {
        $warehouse = $storeRequest->warehouse;
        $branch = $warehouse?->branch;

        if (
            ! $warehouse
            || ! $branch
            || ! $warehouse->is_active
            || ! $branch->is_active
        ) {
            return false;
        }

        return $this->canAccessStoreRequest(
            $storeRequest,
            $user,
        );
    }

    /**
     * Check access to a Goods Issue record.
     *
     * When operationalLocation is true, inactive
     * Warehouse or Branch prevents new operations.
     */
    public function canAccessGoodsIssue(
        GoodsIssue $goodsIssue,
        User $user,
        bool $operationalLocation = false,
    ): bool {
        $warehouse = $goodsIssue->warehouse;
        $branch = $warehouse?->branch;
        $storeRequest = $goodsIssue->storeRequest;

        if (
            ! $warehouse
            || ! $branch
            || ! $storeRequest
        ) {
            return false;
        }

        if (
            (int) $goodsIssue->company_id
                !== (int) $warehouse->company_id
            || (int) $goodsIssue->warehouse_id
                !== (int) $warehouse->getKey()
            || (int) $warehouse->company_id
                !== (int) $branch->company_id
            || (int) $warehouse->branch_id
                !== (int) $branch->getKey()
            || (int) $storeRequest->company_id
                !== (int) $goodsIssue->company_id
            || (int) $storeRequest->warehouse_id
                !== (int) $goodsIssue->warehouse_id
            || (int) $storeRequest->department_id
                !== (int) $goodsIssue->department_id
        ) {
            return false;
        }

        if (
            $operationalLocation
            && (
                ! $warehouse->is_active
                || ! $branch->is_active
            )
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
                === (int) $goodsIssue->company_id
            && (int) $user->company_id
                === (int) $warehouse->company_id
            && (int) $user->branch_id
                === (int) $warehouse->branch_id;
    }
}
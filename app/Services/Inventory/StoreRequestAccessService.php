<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\StoreRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class StoreRequestAccessService
{
    /**
     * Apply the Store Request visibility rules.
     *
     * Visibility rules:
     *
     * 1. SuperAdmin:
     *    Can view all Store Requests.
     *
     * 2. Warehouse:
     *    Can view all Store Requests within the same Company.
     *
     * 3. Department Head:
     *    Can only view submitted Store Requests
     *    belonging to their own Department.
     *
     * 4. Other users:
     *    Can only view Store Requests belonging
     *    to their own Department.
     *
     * Cross-department approval assignments do not
     * grant additional Store Request list visibility.
     */
    public function applyVisibility(
        Builder $query,
        User $user,
    ): Builder {

        /*
        |--------------------------------------------------------------------------
        | SuperAdmin Access
        |--------------------------------------------------------------------------
        */

        if ($user->isSuperAdmin()) {
            return $query;
        }

        /*
        |--------------------------------------------------------------------------
        | Active User Validation
        |--------------------------------------------------------------------------
        */

        if (
            ! $user->is_active
            || ! $user->company_id
        ) {
            return $query->whereRaw('1 = 0');
        }

        /*
        |--------------------------------------------------------------------------
        | Company Isolation
        |--------------------------------------------------------------------------
        */

        $query->where(
            'store_requests.company_id',
            $user->company_id,
        );

        /*
        |--------------------------------------------------------------------------
        | Warehouse Role Validation
        |--------------------------------------------------------------------------
        */

        $hasWarehouseRole = $user->roles()
            ->where('roles.name', 'Warehouse')
            ->where('roles.guard_name', 'web')
            ->where('roles.is_active', true)
            ->exists();

        /*
        |--------------------------------------------------------------------------
        | Warehouse Access
        |--------------------------------------------------------------------------
        |
        | Warehouse users can view all Store Requests
        | within their own Company, regardless of Department.
        |
        */

        if ($hasWarehouseRole) {
            return $query;
        }

        /*
        |--------------------------------------------------------------------------
        | Department Head Role Validation
        |--------------------------------------------------------------------------
        */

        $hasDepartmentHeadRole = $user->roles()
            ->where('roles.name', 'Dept Head')
            ->where('roles.guard_name', 'web')
            ->where('roles.is_active', true)
            ->exists();

        /*
        |--------------------------------------------------------------------------
        | Department Validation
        |--------------------------------------------------------------------------
        |
        | All non-Warehouse users must have a Department.
        | Users without a Department cannot view Store Requests.
        |
        */

        if (! $user->department_id) {
            return $query->whereRaw('1 = 0');
        }

        /*
        |--------------------------------------------------------------------------
        | Own Department Visibility
        |--------------------------------------------------------------------------
        |
        | Users can only view Store Requests belonging
        | to their own Department.
        |
        */

        $query->where(
            'store_requests.department_id',
            $user->department_id,
        );

        /*
        |--------------------------------------------------------------------------
        | Department Head Visibility Restriction
        |--------------------------------------------------------------------------
        |
        | Department Heads can only view submitted Store Requests.
        | DRAFT documents remain visible only to their creators
        | through the applicable access rules, not to Dept Heads
        | as Department Heads.
        |
        */

        if ($hasDepartmentHeadRole) {
            $query->where(
                'store_requests.status',
                '!=',
                StoreRequest::STATUS_DRAFT,
            );
        }

        return $query;
    }

    /**
     * Check whether a user may view a specific Store Request.
     */
    public function canView(
        StoreRequest $storeRequest,
        User $user,
    ): bool {
        return $this->applyVisibility(
            StoreRequest::query(),
            $user,
        )
            ->whereKey($storeRequest->getKey())
            ->exists();
    }
}
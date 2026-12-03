<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StoreRequest;
use App\Models\User;
use App\Services\Inventory\StoreRequestAccessService;

class StoreRequestPolicy
{
    /**
     * Super Administrator bypass.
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
        return $user->can('ViewAny:StoreRequest');
    }

    public function view(
        User $user,
        StoreRequest $model,
    ): bool {
        return $user->can('View:StoreRequest')
            && app(StoreRequestAccessService::class)->canView(
                $model,
                $user,
            );
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StoreRequest');
    }

    public function update(
        User $user,
        StoreRequest $model,
    ): bool {
        return $user->can('Update:StoreRequest')
            && $model->canEdit()
            && (int) $model->created_by === (int) $user->getKey();
    }

    public function delete(
        User $user,
        StoreRequest $model,
    ): bool {
        return $user->can('Delete:StoreRequest')
            && $model->canDelete()
            && (int) $model->created_by === (int) $user->getKey();
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StoreRequest');
    }

    /**
     * Submit Store Request.
     */
    public function submit(
        User $user,
        StoreRequest $model,
    ): bool {
        return $user->can('Submit:StoreRequest')
            && $model->canEdit()
            && (int) $model->created_by === (int) $user->getKey();
    }

    /**
     * Cancel Store Request.
     *
     * Staff: Own Store Request only.
     * Dept Head: Any Store Request within the same Company.
     */
    public function cancel(
        User $user,
        StoreRequest $model,
    ): bool {
        if (
            ! $user->can('Cancel:StoreRequest')
            || ! $user->is_active
            || ! $model->canCancel()
            || (int) $user->company_id !== (int) $model->company_id
        ) {
            return false;
        }

        $isDepartmentHead = $user->roles()
            ->where('roles.name', 'Dept Head')
            ->where('roles.guard_name', 'web')
            ->where('roles.is_active', true)
            ->exists();

        if ($isDepartmentHead) {
            return true;
        }

        return (int) $model->created_by === (int) $user->getKey();
    }
}
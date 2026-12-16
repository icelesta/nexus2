<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\GoodsIssue;
use App\Models\User;
use App\Services\Inventory\GoodsIssueAccessService;

class GoodsIssuePolicy
{
    /**
     * Super Administrator bypass.
     *
     * Operational location validation remains enforced
     * inside GoodsIssueService.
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
        return $user->can('ViewAny:GoodsIssue');
    }

    public function view(
        User $user,
        GoodsIssue $model,
    ): bool {
        return $user->can('View:GoodsIssue')
            && app(GoodsIssueAccessService::class)
                ->canAccessGoodsIssue($model, $user);
    }

    public function create(User $user): bool
    {
        return $user->is_active
            && $user->can('Create:GoodsIssue');
    }

    public function update(
        User $user,
        GoodsIssue $model,
    ): bool {
        return $user->can('Update:GoodsIssue')
            && $model->canEdit()
            && app(GoodsIssueAccessService::class)
                ->canAccessGoodsIssue($model, $user);
    }

    public function complete(
        User $user,
        GoodsIssue $model,
    ): bool {
        return $user->can('Complete:GoodsIssue')
            && $model->canComplete()
            && app(GoodsIssueAccessService::class)
                ->canAccessGoodsIssue(
                    $model,
                    $user,
                    operationalLocation: true,
                );
    }

    public function cancel(
        User $user,
        GoodsIssue $model,
    ): bool {
        return $user->can('Cancel:GoodsIssue')
            && $model->canCancel()
            && app(GoodsIssueAccessService::class)
                ->canAccessGoodsIssue($model, $user);
    }

    public function delete(
        User $user,
        GoodsIssue $model,
    ): bool {
        return $user->can('Delete:GoodsIssue')
            && $model->isDraft()
            && app(GoodsIssueAccessService::class)
                ->canAccessGoodsIssue($model, $user);
    }
    
}
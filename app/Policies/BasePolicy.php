<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/**
 * Base policy that centralizes role checks. Money-affecting actions
 * (create/update/delete) require Owner or Accountant; load editing allows
 * Dispatcher too. Settings strictly Owner.
 */
abstract class BasePolicy
{
    protected function canSeeMoney(User $user): bool
    {
        return $user->role?->canSeeMoney() ?? false;
    }

    protected function canEditLoads(User $user): bool
    {
        return $user->role?->canEditLoads() ?? false;
    }

    protected function isOwner(User $user): bool
    {
        return $user->role === Role::Owner;
    }
}

<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Load;
use App\Models\User;

class LoadPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Load $load): bool { return true; }

    public function create(User $user): bool
    {
        return $this->canEditLoads($user);
    }

    public function update(User $user, Load $load): bool
    {
        return $this->canEditLoads($user);
    }

    public function delete(User $user, Load $load): bool
    {
        return $this->isOwner($user);
    }

    /** Money fields on a load (rate, driver_pay, my_fee) need accountant/owner. */
    public function editMoney(User $user, Load $load): bool
    {
        return $this->canSeeMoney($user);
    }
}

<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Driver;
use App\Models\User;

class DriverPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Driver $driver): bool { return true; }
    public function create(User $user): bool { return $this->canEditLoads($user); }
    public function update(User $user, Driver $driver): bool { return $this->canEditLoads($user); }
    public function delete(User $user, Driver $driver): bool { return $this->isOwner($user); }
}

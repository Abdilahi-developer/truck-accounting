<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Truck;
use App\Models\User;

class TruckPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Truck $truck): bool { return true; }
    public function create(User $user): bool { return $this->canEditLoads($user); }
    public function update(User $user, Truck $truck): bool { return $this->canEditLoads($user); }
    public function delete(User $user, Truck $truck): bool { return $this->isOwner($user); }
}

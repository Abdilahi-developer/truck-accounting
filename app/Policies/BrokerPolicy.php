<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Broker;
use App\Models\User;

class BrokerPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Broker $broker): bool { return true; }
    public function create(User $user): bool { return $this->canEditLoads($user); }
    public function update(User $user, Broker $broker): bool { return $this->canEditLoads($user); }
    public function delete(User $user, Broker $broker): bool { return $this->isOwner($user); }
}

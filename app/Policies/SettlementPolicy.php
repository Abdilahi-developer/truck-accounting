<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Settlement;
use App\Models\User;

class SettlementPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->canSeeMoney($user); }
    public function view(User $user, Settlement $settlement): bool { return $this->canSeeMoney($user); }
    public function create(User $user): bool { return $this->canSeeMoney($user); }
    public function update(User $user, Settlement $settlement): bool { return $this->canSeeMoney($user); }
    public function delete(User $user, Settlement $settlement): bool { return $this->isOwner($user); }
}

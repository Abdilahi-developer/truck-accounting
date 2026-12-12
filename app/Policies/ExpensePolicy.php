<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->canSeeMoney($user); }
    public function view(User $user, Expense $expense): bool { return $this->canSeeMoney($user); }
    public function create(User $user): bool { return $this->canSeeMoney($user); }
    public function update(User $user, Expense $expense): bool { return $this->canSeeMoney($user); }
    public function delete(User $user, Expense $expense): bool { return $this->isOwner($user); }
}

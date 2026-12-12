<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->canSeeMoney($user); }
    public function view(User $user, Invoice $invoice): bool { return $this->canSeeMoney($user); }
    public function create(User $user): bool { return $this->canSeeMoney($user); }
    public function update(User $user, Invoice $invoice): bool { return $this->canSeeMoney($user); }
    public function delete(User $user, Invoice $invoice): bool { return $this->isOwner($user); }
    public function recordPayment(User $user, Invoice $invoice): bool { return $this->canSeeMoney($user); }
    public function factor(User $user, Invoice $invoice): bool { return $this->isOwner($user); }
}

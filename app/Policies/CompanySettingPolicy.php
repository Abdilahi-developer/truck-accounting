<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CompanySetting;
use App\Models\User;

class CompanySettingPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, CompanySetting $settings): bool { return true; }
    public function create(User $user): bool { return $this->isOwner($user); }
    public function update(User $user, CompanySetting $settings): bool { return $this->isOwner($user); }
    public function delete(User $user, CompanySetting $settings): bool { return false; }
}

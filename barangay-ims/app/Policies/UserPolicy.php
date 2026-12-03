<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function before(User $user, string $ability = ''): ?bool
    {
        // User management was admin-only; the secretary owns it now.
        return $user->hasAnyRole(User::CORE_EDITORS) ? true : null;
    }

    public function viewAny(User $user): bool { return false; }
    public function create(User $user): bool { return false; }
    public function update(User $user, User $model): bool { return false; }
    public function delete(User $user, User $model): bool { return false; }
}

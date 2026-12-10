<?php

namespace App\Policies;

use App\Models\Resident;
use App\Models\User;

class ResidentPolicy extends CoreRecordPolicy
{
    /**
     * Creating a portal login for a resident is account management, so it
     * stays with the secretary (same as UserPolicy). A resident can have at
     * most one linked account (users.resident_id is unique).
     */
    public function createAccount(User $user, Resident $resident): bool
    {
        return $user->hasAnyRole(User::CORE_EDITORS)
            && ! $resident->account()->exists();
    }
}

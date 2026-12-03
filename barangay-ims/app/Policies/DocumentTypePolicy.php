<?php

namespace App\Policies;

use App\Models\DocumentType;
use App\Models\User;

class DocumentTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(User::ROLES);
    }

    // Document types are reference data the secretary adds or removes; there is
    // deliberately no update ability (no status toggle, no fee edits).
    public function create(User $user): bool
    {
        return $user->hasAnyRole(User::CORE_EDITORS);
    }

    public function delete(User $user, DocumentType $documentType): bool
    {
        return $user->hasAnyRole(User::CORE_EDITORS);
    }
}

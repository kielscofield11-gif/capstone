<?php

namespace App\Policies;

use App\Models\DocumentTemplate;
use App\Models\User;

class DocumentTemplatePolicy
{
    // Template management was admin-only; the secretary owns it now.
    public function before(User $user): ?bool { return $user->hasAnyRole(User::CORE_EDITORS) ? true : null; }
    public function viewAny(User $user): bool { return false; }
    public function create(User $user): bool { return false; }
    public function update(User $user, DocumentTemplate $template): bool { return false; }
}

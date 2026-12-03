<?php

namespace App\Policies;

use App\Models\DocumentRequest;
use App\Models\User;

class DocumentRequestPolicy extends CoreRecordPolicy
{
    // Document requests have no edit route: once recorded they move through
    // their status flow, and a mistake is fixed by cancelling and recreating.
    public function update(User $user, mixed $model): bool
    {
        return false;
    }

    public function approve(User $user, DocumentRequest $document): bool
    {
        return $user->hasAnyRole(User::DOCUMENT_PROCESSORS);
    }

    public function release(User $user, DocumentRequest $document): bool
    {
        return $user->hasAnyRole(User::DOCUMENT_PROCESSORS);
    }

    public function cancel(User $user, DocumentRequest $document): bool
    {
        return $user->hasAnyRole(User::DOCUMENT_PROCESSORS);
    }

    public function render(User $user, DocumentRequest $document): bool
    {
        return $this->view($user, $document) && $user->hasAnyRole(User::DOCUMENT_PROCESSORS);
    }
}

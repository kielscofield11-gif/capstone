<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_SECRETARY = 'secretary';
    public const ROLE_CAPTAIN = 'captain';

    public const ROLES = [
        self::ROLE_SECRETARY,
        self::ROLE_CAPTAIN,
    ];

    // Capability split between the two remaining roles:
// //   captain    — field staff: records new data, authors announcement drafts,
    //                approves/releases document requests.
    //   secretary  — senior: edits and deletes, reviews and publishes drafts,
    //                manages users, audit logs, templates and document types.
    public const CORE_CREATORS = [self::ROLE_SECRETARY, self::ROLE_CAPTAIN];
    public const CORE_EDITORS = [self::ROLE_SECRETARY];
    public const DOCUMENT_PROCESSORS = [self::ROLE_SECRETARY, self::ROLE_CAPTAIN];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles);
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_SECRETARY => 'Secretary',
            self::ROLE_CAPTAIN => 'Barangay Captain',
            default => ucfirst((string) $this->role),
        };
    }
}

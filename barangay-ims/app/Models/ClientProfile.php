<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Application details submitted by a resident who self-registered a client
 * account. Used by the secretary to link the account to a resident record
 * (or to create one) when approving the account.
 */
class ClientProfile extends Model
{
    protected $fillable = [
        'user_id',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'gender',
        'birth_date',
        'civil_status',
        'phone',
        'purok',
        'street_address',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    public function getFullNameAttribute(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->last_name, $this->suffix])
            ->filter()
            ->implode(' '));
    }
}

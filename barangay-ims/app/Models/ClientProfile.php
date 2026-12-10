<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Application details submitted by a resident who self-registered a client
 * account. Used by the secretary to link the account to a resident record
 * (or create a resident record from the application) when approving it.
 * The account itself is always created by the resident, never by staff.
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
        'birthplace',
        'civil_status',
        'nationality',
        'occupation',
        'height',
        'weight',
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

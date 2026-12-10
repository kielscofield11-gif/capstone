<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentRequest extends Model
{
    protected $fillable = [
        'control_number',
        'resident_id',
        'document_type_id',
        'purpose',
        'community_tax_no',
        'community_tax_amount',
        'valid_until',
        'remarks',
        'status',
        'fee_amount',
        'requested_by',
        'approved_by',
        'approved_date',
        'released_date',
        'issued_document_snapshot',
        'issued_at',
    ];

    protected $casts = [
        'fee_amount' => 'decimal:2',
        'community_tax_amount' => 'decimal:2',
        'approved_date' => 'date',
        'valid_until' => 'date',
        'released_date' => 'date',
        'issued_document_snapshot' => 'array',
        'issued_at' => 'datetime',
    ];

    public function resident()
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function documentType()
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Estimated release date from filing + the document type's processing
     * window. Only meaningful while the request is still in flight.
     */
    public function getExpectedReleaseDateAttribute(): ?\Illuminate\Support\Carbon
    {
        if (! $this->created_at || $this->documentType?->processing_days === null) {
            return null;
        }

        return $this->created_at->copy()->addDays((int) $this->documentType->processing_days);
    }

    public function getIsReadyForPickupAttribute(): bool
    {
        return $this->status === 'released';
    }
}

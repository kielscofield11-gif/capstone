<?php

namespace App\Services;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;

/**
 * Shared creation logic for document requests so the staff flow and the
 * client (resident self-service) flow allocate control numbers and default
 * fees the same way.
 */
class DocumentRequestService
{
    /**
     * Create a document request with an allocated control number.
     *
     * @param  array  $attributes  Validated input: resident_id, document_type_id,
     *                             purpose, remarks, fee_amount (optional), requested_by.
     */
    public function create(array $attributes): DocumentRequest
    {
        return DB::transaction(function () use ($attributes) {
            $year = now()->year;
            $attributes['control_number'] = app(NumberSequenceService::class)->nextFormatted(
                'document_control', 'DC', $year,
                fn () => $this->historicalMaximum(DocumentRequest::query()->whereYear('created_at', $year)->pluck('control_number'), 'DC', $year)
            );

            if (! array_key_exists('fee_amount', $attributes) || $attributes['fee_amount'] === null) {
                $attributes['fee_amount'] = DocumentType::find($attributes['document_type_id'])?->fee_amount;
            }

            return DocumentRequest::create($attributes);
        });
    }

    private function historicalMaximum($numbers, string $prefix, int $year): int
    {
        $maximum = 0;
        foreach ($numbers as $number) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-'.$year.'-(\d+)$/', (string) $number, $matches)) {
                $maximum = max($maximum, (int) $matches[1]);
            }
        }
        return $maximum;
    }
}

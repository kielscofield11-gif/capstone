@extends('layouts.app')

@section('title', 'New Document Request')
@section('header', 'New Document Request')

@php
    // Options for the two searchable pickers. Document types also carry the fee,
    // processing days and requirements the page scripts use.
    $residentOptions = $residents->map(function ($resident) {
        $meta = collect([
            $resident->birth_date ? 'b. '.$resident->birth_date->format('Y') : null,
            $resident->purok,
        ])->filter()->implode(' · ');

        return [
            'value' => $resident->id,
            'label' => $meta ? "{$resident->full_name} — {$meta}" : $resident->full_name,
        ];
    })->values()->all();

    $documentTypeOptions = $documentTypes->map(fn ($dt) => [
        'value' => $dt->id,
        'label' => $dt->name.' (₱'.number_format($dt->fee_amount, 2).')',
        'fee' => $dt->fee_amount,
        'days' => $dt->processing_days,
        'requirements' => $dt->requirements,
        'is_clearance' => $dt->isBarangayClearance(),
    ])->values()->all();

    $selectedType = collect($documentTypeOptions)->firstWhere('value', (int) old('document_type_id'));
@endphp

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 max-w-lg mx-auto">
    <form method="POST" action="{{ route('documents.store') }}" class="p-6 md:p-8 space-y-5">
        @csrf

        <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800"><strong>Control Number:</strong> Automatically generated upon saving.</div>

        <x-search-select name="resident_id" label="Resident" :required="true"
            :options="$residentOptions" :value="old('resident_id')"
            placeholder="Search resident by name…" />

        <x-search-select name="document_type_id" label="Document Type" :required="true"
            :options="$documentTypeOptions" :value="old('document_type_id')"
            placeholder="Search document type…" />

        <div id="type-information" class="{{ $selectedType ? '' : 'hidden' }} rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
            <p class="font-semibold text-gray-900" id="type-processing"></p>
            <div class="mt-2"><span class="font-medium text-gray-700">Requirements</span><div id="type-requirements" class="mt-1 whitespace-pre-line text-gray-600"></div></div>
        </div>

        <div>
            <label for="fee_amount" class="block text-sm font-medium text-gray-700 mb-1">Fee Amount</label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">₱</span>
                <input type="number" name="fee_amount" id="fee_amount" value="{{ old('fee_amount') }}" step="0.01" min="0"
                    class="w-full border rounded-lg pl-8 pr-3 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 @error('fee_amount') border-red-400 ring-2 ring-red-200 @else border-gray-300 @enderror"
                    @error('fee_amount') aria-invalid="true" aria-describedby="error-fee_amount" @enderror>
            </div>
            @error('fee_amount') <p id="error-fee_amount" class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <x-input-field name="purpose" label="Purpose" type="textarea" :required="true" placeholder="Reason for request..." value="{{ old('purpose') }}" />

        <x-input-field name="remarks" label="Remarks" type="textarea" placeholder="Additional notes..." value="{{ old('remarks') }}" />

        {{-- Printed on the official Barangay Clearance form only. --}}
        <div id="clearance-details" class="{{ $selectedType && $selectedType['is_clearance'] ? '' : 'hidden' }} space-y-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-sm font-medium text-emerald-800">Barangay Clearance details <span class="font-normal text-emerald-600">(printed on the form)</span></p>
            <x-input-field name="community_tax_no" label="Community Tax No. (Comm. Tax)" placeholder="CTC number" value="{{ old('community_tax_no') }}" />
            <div>
                <label for="community_tax_amount" class="block text-sm font-medium text-gray-700 mb-1">Community Tax Amount</label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">₱</span>
                    <input type="number" name="community_tax_amount" id="community_tax_amount" value="{{ old('community_tax_amount') }}" step="0.01" min="0"
                        class="w-full border rounded-lg pl-8 pr-3 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 border-gray-300">
                </div>
            </div>
            <x-input-field name="valid_until" label="Valid Until (Validity)" type="date" value="{{ old('valid_until') }}" />
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-gray-100 [&>*]:w-full sm:[&>*]:w-auto [&>*]:min-h-11">
            <a href="{{ route('documents.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 hover:text-gray-900 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">Cancel</a>
            <button type="submit" class="px-5 py-2.5 text-sm font-medium bg-brand-800 text-white rounded-lg hover:bg-brand-900 focus:ring-4 focus:ring-brand-200 transition-all">Save Request</button>
        </div>
    </form>
</div>

@endsection

@push('scripts')
<script>
    // Picking a document type in the search-select prefill the fee and the
    // requirements panel, the same way the old <select> change handler did.
    function updateTypeInformation(option) {
        const panel = document.getElementById('type-information');
        if (!option?.value) { panel?.classList.add('hidden'); return; }
        panel?.classList.remove('hidden');
        document.getElementById('type-processing').textContent = option.days
            ? `Estimated Processing Time: ${option.days} day(s)`
            : 'Processing time not specified';
        document.getElementById('type-requirements').textContent = option.requirements || 'No requirements specified.';

        // The printed Barangay Clearance form has extra fields.
        document.getElementById('clearance-details')?.classList.toggle('hidden', !option.is_clearance);
    }

    document.addEventListener('search-select:change', function (event) {
        if (event.detail.name !== 'document_type_id') return;
        const option = event.detail.option;
        const feeField = document.getElementById('fee_amount');
        if (feeField && option?.fee !== undefined && option.fee !== null) {
            feeField.value = option.fee;
        }
        updateTypeInformation(option);
    });

    // Redisplayed form (validation error or old input): restore the panel.
    updateTypeInformation(@json($selectedType));
</script>
@endpush
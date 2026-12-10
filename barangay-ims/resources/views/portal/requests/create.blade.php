@extends('layouts.client')
@section('title', 'New Request')

@php
    // Search-bar picker options; fee/days ride along so picking a document
    // can update the fee summary without another request.
    $documentTypeOptions = $documentTypes->map(fn ($type) => [
        'value' => $type->id,
        'label' => $type->name.' — ₱'.number_format($type->fee_amount, 2).($type->processing_days ? ' · ~'.$type->processing_days.' day(s)' : ''),
        'fee' => $type->fee_amount,
        'days' => $type->processing_days,
    ])->values()->all();

    $selectedType = collect($documentTypeOptions)->firstWhere('value', (int) old('document_type_id'));
@endphp

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Request a Document</h1>
        <p class="text-sm text-gray-500">Fill in the details below. We will notify you when your request is approved and ready for release.</p>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 sm:p-6">
        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-gray-100">
            <div class="w-10 h-10 rounded-full bg-brand-100 text-brand-800 flex items-center justify-center text-sm font-bold">{{ strtoupper(substr($resident->first_name, 0, 1) . substr($resident->last_name, 0, 1)) }}</div>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-900">{{ $resident->full_name }}</p>
                <p class="text-xs text-gray-500">{{ $resident->purok ? $resident->purok . ' · ' : '' }}Requesting as this resident</p>
            </div>
        </div>

        <form method="POST" action="{{ route('portal.requests.store') }}" class="space-y-5">
            @csrf

            <div>
                <x-search-select name="document_type_id" label="Document Type" :required="true"
                    :options="$documentTypeOptions" :value="old('document_type_id')"
                    placeholder="Search document by name…" />
                @if($documentTypes->isEmpty())
                    <p class="text-xs text-amber-600 mt-1">No document types are available right now. Please contact the barangay hall.</p>
                @endif
            </div>

            <div>
                <label for="purpose" class="block text-sm font-medium text-gray-700 mb-1">Purpose <span class="text-red-500">*</span></label>
                <textarea name="purpose" id="purpose" rows="3" maxlength="2000" required placeholder="e.g. Employment requirement, school enrollment..." class="w-full border rounded-lg px-3 py-2.5 text-sm border-gray-300 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 @error('purpose') border-red-400 ring-2 ring-red-200 @enderror">{{ old('purpose') }}</textarea>
                @error('purpose')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="remarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks <span class="text-gray-400 font-normal">(optional)</span></label>
                <textarea name="remarks" id="remarks" rows="2" maxlength="2000" placeholder="Any additional details for the barangay office" class="w-full border rounded-lg px-3 py-2.5 text-sm border-gray-300 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 @error('remarks') border-red-400 ring-2 ring-red-200 @enderror">{{ old('remarks') }}</textarea>
                @error('remarks')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div id="fee-summary" class="hidden rounded-lg bg-brand-50 border border-brand-100 px-4 py-3 text-sm text-brand-900">
                Estimated fee: <strong id="fee-value">₱0.00</strong> — payable at the barangay hall upon release.
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('portal.requests.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 hover:text-gray-900 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors text-center">Cancel</a>
                <button type="submit" data-loading-text="Submitting..." class="px-5 py-2.5 text-sm font-medium bg-brand-800 text-white rounded-lg hover:bg-brand-900 focus:ring-4 focus:ring-brand-200 transition-all">Submit Request</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Picking a document in the search bar updates the fee summary, the
    // same way the old <select> change handler did.
    function updateFeeSummary(option) {
        var summary = document.getElementById('fee-summary');
        var feeValue = document.getElementById('fee-value');
        var fee = option && option.fee !== undefined && option.fee !== null ? parseFloat(option.fee) : null;

        if (fee !== null && !isNaN(fee)) {
            feeValue.textContent = '₱' + fee.toFixed(2);
            summary.classList.remove('hidden');
        } else {
            summary.classList.add('hidden');
        }
    }

    document.addEventListener('search-select:change', function (event) {
        if (event.detail.name !== 'document_type_id') return;
        updateFeeSummary(event.detail.option);
    });

    // Redisplayed form (validation error or old input): restore the summary.
    updateFeeSummary(@json($selectedType));
</script>
@endpush

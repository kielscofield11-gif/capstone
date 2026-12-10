@extends('layouts.app')

@section('title', 'Edit Blotter')
@section('header', 'Edit Blotter')

@php
    // Search-bar picker options. The birth year / purok suffix tells apart
    // residents who share the same name in the search results.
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
@endphp

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 max-w-2xl mx-auto">
    <form method="POST" action="{{ route('blotters.update', $blotter) }}" class="p-6 md:p-8 space-y-6">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Blotter Number</label><div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-semibold text-gray-900">{{ $blotter->blotter_number }}</div></div>
            <x-input-field name="incident_type" label="Incident Type" :required="true" placeholder="Physical Injury" value="{{ old('incident_type', $blotter->incident_type) }}" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-search-select name="complainant_id" label="Complainant" :required="true"
                :options="$residentOptions" :value="old('complainant_id', $blotter->complainant_id)"
                placeholder="Search complainant by name…" />
            <x-search-select name="respondent_id" label="Respondent" :required="true"
                :options="$residentOptions" :value="old('respondent_id', $blotter->respondent_id)"
                placeholder="Search respondent by name…" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input-field name="incident_date" label="Incident Date" type="date" :required="true" value="{{ old('incident_date', $blotter->incident_date->format('Y-m-d')) }}" />
            <x-input-field name="incident_location" label="Incident Location" placeholder="Barangay Hall" value="{{ old('incident_location', $blotter->incident_location) }}" />
        </div>

        <x-input-field name="details" label="Details" type="textarea" :required="true" placeholder="Describe the incident..." value="{{ old('details', $blotter->details) }}" />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input-field name="status" label="Status" type="select" :required="true" value="{{ old('status', $blotter->status) }}" :options="['pending' => 'Pending', 'hearing' => 'Hearing', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed']" />
            <x-input-field name="hearing_date" label="Hearing Date" type="date" value="{{ old('hearing_date', $blotter->hearing_date?->format('Y-m-d')) }}" />
        </div>

        <x-input-field name="resolution" label="Resolution" type="textarea" placeholder="Resolution details..." value="{{ old('resolution', $blotter->resolution) }}" />

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-gray-100 [&>*]:w-full sm:[&>*]:w-auto [&>*]:min-h-11">
            <a href="{{ route('blotters.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 hover:text-gray-900 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">Cancel</a>
            <button type="submit" class="px-5 py-2.5 text-sm font-medium bg-brand-800 text-white rounded-lg hover:bg-brand-900 focus:ring-4 focus:ring-brand-200 transition-all">Update Blotter</button>
        </div>
    </form>
</div>
@endsection

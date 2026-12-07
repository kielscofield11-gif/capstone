@extends('layouts.client')
@section('title', 'Request ' . $document->control_number)

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('portal.requests.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Back to my requests</a>
            <h1 class="mt-1 text-xl sm:text-2xl font-bold text-gray-900">{{ $document->control_number }}</h1>
        </div>
        <x-status-badge :status="$document->status" size="lg">{{ ucfirst($document->status) }}</x-status-badge>
    </div>

    {{-- Status timeline --}}
    @php
        $steps = ['pending' => 'Submitted', 'approved' => 'Approved', 'released' => 'Released'];
        $order = ['pending' => 1, 'approved' => 2, 'released' => 3];
        $current = $order[$document->status] ?? 0;
        $isCancelled = $document->status === 'cancelled';
    @endphp
    @if($isCancelled)
        <div class="bg-gray-50 border border-gray-200 rounded-xl px-5 py-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-gray-600">This request was cancelled. If you still need the document, you may submit a new request.</p>
        </div>
    @else
        <ol class="bg-white rounded-xl border border-gray-100 shadow-sm px-5 py-4 flex items-center gap-2 sm:gap-4 text-xs sm:text-sm">
            @foreach($steps as $key => $label)
                @php $reached = ($order[$key] ?? 0) <= $current; @endphp
                <li class="flex items-center gap-2 flex-1 {{ !$loop->last ? 'border-r border-gray-100 pr-2 sm:pr-4' : '' }}">
                    <span class="w-6 h-6 shrink-0 rounded-full flex items-center justify-center text-[10px] font-bold {{ $reached ? 'bg-brand-700 text-white' : 'bg-gray-100 text-gray-400' }}">{{ $loop->iteration }}</span>
                    <span class="{{ $reached ? 'text-gray-900 font-medium' : 'text-gray-400' }}">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    @endif

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 sm:p-6">
        <dl class="grid grid-cols-1 min-[390px]:grid-cols-2 gap-x-6 gap-y-4 text-sm">
            <div>
                <dt class="text-gray-500 text-xs">Document Type</dt>
                <dd class="font-medium text-gray-900 mt-0.5">{{ $document->documentType?->name ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs">Fee</dt>
                <dd class="font-medium text-gray-900 mt-0.5">₱{{ number_format($document->fee_amount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs">Date Filed</dt>
                <dd class="font-medium text-gray-900 mt-0.5">{{ $document->created_at->format('M d, Y h:i A') }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 text-xs">Estimated Release</dt>
                <dd class="font-medium text-gray-900 mt-0.5">{{ $expectedReleaseDate ? $expectedReleaseDate->format('M d, Y') : 'To be advised' }}</dd>
            </div>
            @if($document->approved_date)
            <div>
                <dt class="text-gray-500 text-xs">Date Approved</dt>
                <dd class="font-medium text-gray-900 mt-0.5">{{ $document->approved_date->format('M d, Y') }}</dd>
            </div>
            @endif
            @if($document->released_date)
            <div>
                <dt class="text-gray-500 text-xs">Date Released</dt>
                <dd class="font-medium text-gray-900 mt-0.5">{{ $document->released_date->format('M d, Y') }}</dd>
            </div>
            @endif
        </dl>

        @if($document->purpose)
            <div class="mt-4">
                <dt class="text-gray-500 text-xs mb-1">Purpose</dt>
                <dd class="text-sm text-gray-900 bg-gray-50 rounded-lg p-4 break-anywhere">{{ $document->purpose }}</dd>
            </div>
        @endif
        @if($document->remarks)
            <div class="mt-4">
                <dt class="text-gray-500 text-xs mb-1">Remarks</dt>
                <dd class="text-sm text-gray-900 bg-gray-50 rounded-lg p-4 break-anywhere">{{ $document->remarks }}</dd>
            </div>
        @endif

        <p class="mt-4 text-xs text-gray-500">Fees are payable at the barangay hall upon release. Bring a valid ID and this control number.</p>

        @if($document->status === 'pending')
            <form method="POST" action="{{ route('portal.requests.cancel', $document) }}" class="mt-4 pt-4 border-t border-gray-100" onsubmit="return confirm('Cancel request {{ $document->control_number }}? This cannot be undone.');">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700 hover:underline">Cancel this request</button>
            </form>
        @endif
    </div>
</div>
@endsection

@extends('layouts.client')
@section('title', 'My Requests')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">My Document Requests</h1>
            <p class="text-sm text-gray-500">Track the status of your requests</p>
        </div>
        <a href="{{ route('portal.requests.create') }}" class="inline-flex items-center gap-1.5 bg-brand-800 text-white px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-900 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Request
        </a>
    </div>

    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter by status">
        @foreach(['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'released' => 'Released', 'cancelled' => 'Cancelled'] as $value => $label)
            <a href="{{ route('portal.requests.index', $value ? ['status' => $value] : []) }}"
               class="px-4 py-2 rounded-full text-sm font-medium border transition-colors {{ (string) $status === (string) $value ? 'bg-brand-800 border-brand-800 text-white' : 'bg-white border-gray-200 text-gray-600 hover:border-brand-300 hover:text-brand-800' }}"
               @if((string) $status === (string) $value) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="responsive-table overflow-x-auto" tabindex="0" role="region" aria-label="My requests">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Control No.</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Document</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Date Filed</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Fee</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3"><span class="sr-only">View</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($requests as $request)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-5 py-3 font-medium text-gray-900">{{ $request->control_number }}</td>
                            <td class="px-5 py-3 text-gray-600">{{ $request->documentType?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-500 hidden sm:table-cell">{{ $request->created_at->format('M d, Y') }}</td>
                            <td class="px-5 py-3 text-gray-600">₱{{ number_format($request->fee_amount, 2) }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$request->status">{{ ucfirst($request->status) }}</x-status-badge></td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('portal.requests.show', $request) }}" class="text-sm font-medium text-brand-700 hover:underline">View<span class="sr-only"> {{ $request->control_number }}</span></a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500">
                                No requests found.
                                <a href="{{ route('portal.requests.create') }}" class="text-brand-700 font-medium hover:underline">Create one</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">{{ $requests->links() }}</div>
        @endif
    </div>
</div>
@endsection

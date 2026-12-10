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

    {{-- Search (by control number, document name, or purpose) --}}
    <form method="GET" action="{{ route('portal.requests.index') }}" class="flex flex-col sm:flex-row gap-2">
        @if((string) $status !== '')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <div class="relative flex-1">
            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <label for="request-search" class="sr-only">Search requests</label>
            <input id="request-search" type="search" name="search" value="{{ $search ?? '' }}" placeholder="Search by control no., document, or purpose…" class="w-full bg-white border border-gray-200 rounded-lg pl-9 pr-3 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
        </div>
        <button type="submit" class="px-4 py-2.5 bg-brand-800 text-white rounded-lg text-sm font-medium hover:bg-brand-900 transition-colors">Search</button>
        @if(($search ?? '') !== '' || (string) $status !== '')
            <a href="{{ route('portal.requests.index') }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors text-center">Clear</a>
        @endif
    </form>

    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter by status">
        @foreach(['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'released' => 'Released', 'cancelled' => 'Cancelled'] as $value => $label)
            <a href="{{ route('portal.requests.index', array_filter(['status' => $value, 'search' => $search ?? null])) }}"
               class="px-4 py-2 rounded-full text-sm font-medium border transition-colors inline-flex items-center gap-1.5 {{ (string) $status === (string) $value ? 'bg-brand-800 border-brand-800 text-white' : 'bg-white border-gray-200 text-gray-600 hover:border-brand-300 hover:text-brand-800' }}"
               @if((string) $status === (string) $value) aria-current="true" @endif>
                {{ $label }}
                @isset($statusCounts)
                    <span class="min-w-5 h-5 px-1 rounded-full text-[10px] font-bold inline-flex items-center justify-center {{ (string) $status === (string) $value ? 'bg-white text-brand-800' : 'bg-gray-100 text-gray-600' }}">{{ $statusCounts[$value] ?? 0 }}</span>
                @endisset
            </a>
        @endforeach
    </div>

    @if(($search ?? '') !== '')
        <p class="text-sm text-gray-500">Showing results for “<span class="font-medium text-gray-900">{{ $search }}</span>” — {{ $requests->total() }} found</p>
    @endif

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="responsive-table overflow-x-auto" tabindex="0" role="region" aria-label="My requests">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Control No.</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Document</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Date Filed</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Est. Release</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Fee</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3"><span class="sr-only">View</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($requests as $request)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-5 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $request->control_number }}</td>
                            <td class="px-5 py-3 text-gray-600">{{ $request->documentType?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-500 hidden sm:table-cell whitespace-nowrap">{{ $request->created_at->format('M d, Y') }}</td>
                            <td class="px-5 py-3 text-gray-500 hidden md:table-cell whitespace-nowrap">
                                @if($request->is_ready_for_pickup)
                                    <span class="font-medium text-emerald-700">Ready now</span>
                                @elseif($request->status !== 'cancelled' && $request->expected_release_date)
                                    {{ $request->expected_release_date->format('M d, Y') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-600 whitespace-nowrap">₱{{ number_format($request->fee_amount, 2) }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$request->status">{{ ucfirst($request->status) }}</x-status-badge></td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('portal.requests.show', $request) }}" class="text-sm font-medium text-brand-700 hover:underline">View<span class="sr-only"> {{ $request->control_number }}</span></a>
                                @if($request->status === 'pending')
                                    <form method="POST" action="{{ route('portal.requests.cancel', $request) }}" class="inline ml-3" onsubmit="return confirm('Cancel request {{ $request->control_number }}? This cannot be undone.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700 hover:underline">Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-gray-500">
                                @if(($search ?? '') !== '' || (string) $status !== '')
                                    No requests match your search/filters.
                                    <a href="{{ route('portal.requests.index') }}" class="text-brand-700 font-medium hover:underline">Clear filters</a>
                                @else
                                    No requests yet.
                                    <a href="{{ route('portal.requests.create') }}" class="text-brand-700 font-medium hover:underline">Create one</a>
                                @endif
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

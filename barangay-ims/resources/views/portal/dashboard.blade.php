@extends('layouts.client')
@section('title', 'Resident Portal')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-brand-800 to-brand-700 rounded-2xl px-6 py-6 sm:px-8 text-white shadow-sm">
        <p class="text-xs uppercase tracking-widest text-brand-200 font-semibold">Welcome back</p>
        <h1 class="mt-1 text-2xl sm:text-3xl font-bold break-anywhere">{{ auth()->user()->name }}</h1>
        <p class="mt-1 text-sm text-brand-100">
            @if($resident)
                Resident record: {{ $resident->full_name }}@if($resident->purok) · {{ $resident->purok }}@endif
            @else
                Your account is pending verification. Some features are limited until the barangay approves your records.
            @endif
        </p>
        <a href="{{ route('portal.requests.create') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2.5 bg-white text-brand-800 text-sm font-semibold rounded-lg hover:bg-brand-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Request a Document
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Total Requests</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-gray-900">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Pending</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-amber-600">{{ $stats['pending'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Approved</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-blue-600">{{ $stats['approved'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Released</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-emerald-600">{{ $stats['released'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900">Recent Requests</h2>
                <a href="{{ route('portal.requests.index') }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($recentRequests as $request)
                    <div class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-gray-50 transition-colors">
                        <a href="{{ route('portal.requests.show', $request) }}" class="flex items-center justify-between gap-3 min-w-0 flex-1">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ $request->documentType?->name ?? 'Document' }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $request->control_number }} · {{ $request->created_at->format('M d, Y') }}</p>
                            </div>
                            <x-status-badge :status="$request->status">{{ ucfirst($request->status) }}</x-status-badge>
                        </a>
                        @if($request->status === 'pending')
                            <form method="POST" action="{{ route('portal.requests.cancel', $request) }}" class="shrink-0" onsubmit="return confirm('Cancel request {{ $request->control_number }}? This cannot be undone.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700 hover:underline">Cancel</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm text-gray-500">You haven't requested any documents yet.</p>
                        <a href="{{ route('portal.requests.create') }}" class="inline-flex items-center gap-1.5 mt-3 text-sm font-medium text-brand-700 hover:underline">Create your first request →</a>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-semibold text-gray-900">Notifications</h2>
                    <a href="{{ route('notifications.index') }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($notifications as $notification)
                        <div class="px-5 py-3 {{ $notification->read_at ? '' : 'bg-blue-50/40' }}">
                            <p class="text-sm font-medium text-gray-800">{{ $notification->data['title'] ?? 'Notification' }}</p>
                            <p class="text-xs text-gray-500 mt-0.5 break-anywhere">{{ $notification->data['message'] ?? '' }}</p>
                            <p class="text-[11px] text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-center text-sm text-gray-500">No notifications yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-semibold text-gray-900">Announcements</h2>
                    <a href="{{ route('portal.announcements.index') }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($announcements as $announcement)
                        <a href="{{ route('portal.announcements.show', $announcement) }}" class="block px-5 py-3 hover:bg-gray-50 transition-colors">
                            <p class="text-sm font-medium text-gray-800 line-clamp-2">{{ $announcement->title }}</p>
                            <p class="text-[11px] text-gray-400 mt-1">{{ $announcement->published_at?->format('M d, Y') }}</p>
                        </a>
                    @empty
                        <p class="px-5 py-6 text-center text-sm text-gray-500">No announcements right now.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

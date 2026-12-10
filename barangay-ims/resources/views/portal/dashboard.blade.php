@extends('layouts.client')
@section('title', 'Resident Portal')

@section('content')
<div class="space-y-6">
    {{-- Hero --}}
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
        <div class="flex flex-wrap items-center gap-2 mt-4">
            <a href="{{ route('portal.requests.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-brand-800 text-sm font-semibold rounded-lg hover:bg-brand-50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Request a Document
            </a>
            <a href="{{ route('portal.requests.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-900/60 border border-brand-600 text-white text-sm font-semibold rounded-lg hover:bg-brand-900 transition-colors">
                My Requests
                @if($stats['pending'] + $stats['approved'])
                    <span class="min-w-5 h-5 px-1 rounded-full bg-amber-500 text-white text-[10px] font-bold inline-flex items-center justify-center">{{ $stats['pending'] + $stats['approved'] }} active</span>
                @endif
            </a>
            @if($unreadNotificationCount)
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-900/60 border border-brand-600 text-white text-sm font-semibold rounded-lg hover:bg-brand-900 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    {{ $unreadNotificationCount }} unread notification{{ $unreadNotificationCount === 1 ? '' : 's' }}
                </a>
            @endif
        </div>
    </div>

    @if(! $resident)
        <div class="flex items-start gap-3 bg-amber-50 border border-amber-200 rounded-xl px-5 py-4" role="status">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            <div class="text-sm">
                <p class="font-semibold text-amber-900">Account pending verification</p>
                <p class="text-amber-800 mt-0.5">Your account is not linked to a resident record yet. Once the barangay secretary verifies and links it, you can file document requests here. Please visit the barangay hall if this takes too long.</p>
            </div>
        </div>
    @endif

    {{-- Ready for pickup --}}
    @if($readyForPickup->isNotEmpty())
        <section aria-labelledby="ready-heading" class="bg-emerald-50 border border-emerald-200 rounded-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-emerald-100 flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <h2 id="ready-heading" class="font-semibold text-emerald-900">Ready for pickup</h2>
                <span class="text-xs font-medium text-emerald-700">Bring a valid ID and your control number</span>
            </div>
            <ul class="divide-y divide-emerald-100">
                @foreach($readyForPickup as $request)
                    <li>
                        <a href="{{ route('portal.requests.show', $request) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 hover:bg-emerald-100/50 transition-colors">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-900 truncate">{{ $request->documentType?->name ?? 'Document' }}</span>
                                <span class="block text-xs text-gray-500 mt-0.5">{{ $request->control_number }} · Released {{ $request->released_date?->format('M d, Y') ?? $request->created_at->format('M d, Y') }} · Fee ₱{{ number_format($request->fee_amount, 2) }}</span>
                            </span>
                            <x-status-badge :status="$request->status">Ready</x-status-badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Stat cards (clickable -> filtered requests / notifications) --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
        <a href="{{ route('portal.requests.index') }}" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-brand-300 hover:shadow transition-all focus-visible:outline-brand-500">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Total Requests</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-gray-900">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-400 mt-1">View all &rarr;</p>
        </a>
        <a href="{{ route('portal.requests.index', ['status' => 'pending']) }}" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-amber-300 hover:shadow transition-all">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Pending</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-amber-600">{{ $stats['pending'] }}</p>
            <p class="text-xs text-gray-400 mt-1">Awaiting review</p>
        </a>
        <a href="{{ route('portal.requests.index', ['status' => 'approved']) }}" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-blue-300 hover:shadow transition-all">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Approved</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-blue-600">{{ $stats['approved'] }}</p>
            <p class="text-xs text-gray-400 mt-1">In processing</p>
        </a>
        <a href="{{ route('portal.requests.index', ['status' => 'released']) }}" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-emerald-300 hover:shadow transition-all">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Released</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-emerald-600">{{ $stats['released'] }}</p>
            <p class="text-xs text-gray-400 mt-1">Ready / claimed</p>
        </a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-red-300 hover:shadow transition-all col-span-2 lg:col-span-1">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Unread Notifications</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold {{ $unreadNotificationCount ? 'text-red-600' : 'text-gray-900' }}">{{ $unreadNotificationCount }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ $unreadNotificationCount ? 'Tap to review' : 'All caught up' }}</p>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Recent requests --}}
        <section aria-labelledby="recent-heading" class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-2">
                <h2 id="recent-heading" class="font-semibold text-gray-900">Recent Requests</h2>
                <div class="flex items-center gap-3">
                    <a href="{{ route('portal.requests.index', ['status' => 'pending']) }}" class="text-sm font-medium text-amber-700 hover:underline hidden sm:inline">Pending ({{ $stats['pending'] }})</a>
                    <a href="{{ route('portal.requests.index') }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
                </div>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($recentRequests as $request)
                    <div class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-gray-50 transition-colors">
                        <a href="{{ route('portal.requests.show', $request) }}" class="flex items-center justify-between gap-3 min-w-0 flex-1">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ $request->documentType?->name ?? 'Document' }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    {{ $request->control_number }} · {{ $request->created_at->format('M d, Y') }}
                                    @if($request->is_ready_for_pickup)
                                        · Ready for pickup
                                    @elseif($request->status !== 'cancelled' && $request->expected_release_date)
                                        · Est. release {{ $request->expected_release_date->format('M d, Y') }}
                                    @endif
                                </p>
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
                        @if($resident)
                            <p class="text-sm text-gray-500">You haven't requested any documents yet.</p>
                            <a href="{{ route('portal.requests.create') }}" class="inline-flex items-center gap-1.5 mt-3 text-sm font-medium text-brand-700 hover:underline">Create your first request &rarr;</a>
                        @else
                            <p class="text-sm text-gray-500">Requests will appear here once your account is verified.</p>
                        @endif
                    </div>
                @endforelse
            </div>
            @if($stats['cancelled'])
                <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/60">
                    <a href="{{ route('portal.requests.index', ['status' => 'cancelled']) }}" class="text-xs font-medium text-gray-500 hover:text-gray-700 hover:underline">{{ $stats['cancelled'] }} cancelled request{{ $stats['cancelled'] === 1 ? '' : 's' }} &rarr;</a>
                </div>
            @endif
        </section>

        <div class="space-y-6">
            {{-- Notifications (interactive) --}}
            <section aria-labelledby="notifications-heading" class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-2">
                    <h2 id="notifications-heading" class="font-semibold text-gray-900 flex items-center gap-2">
                        Notifications
                        @if($unreadNotificationCount)
                            <span class="min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold inline-flex items-center justify-center">{{ min($unreadNotificationCount, 99) }}</span>
                        @endif
                    </h2>
                    <div class="flex items-center gap-3 shrink-0">
                        @if($unreadNotificationCount)
                            <form method="POST" action="{{ route('notifications.read-all') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs font-medium text-brand-700 hover:underline">Mark all read</button>
                            </form>
                        @endif
                        <a href="{{ route('notifications.index') }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
                    </div>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($notifications as $notification)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full text-left px-5 py-3 hover:bg-gray-50 transition-colors {{ $notification->read_at ? '' : 'bg-blue-50/40' }}">
                                <span class="flex items-start gap-2">
                                    @unless($notification->read_at)
                                        <span class="mt-1.5 w-2 h-2 rounded-full bg-blue-600 shrink-0" aria-label="Unread"></span>
                                    @endunless
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-medium text-gray-800 break-anywhere">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                        <span class="block text-xs text-gray-500 mt-0.5 break-anywhere">{{ $notification->data['message'] ?? '' }}</span>
                                        <span class="block text-[11px] text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }} · {{ $notification->created_at->format('M d, Y h:i A') }}</span>
                                    </span>
                                    <span class="text-brand-700 text-xs font-medium shrink-0 mt-0.5">{{ isset($notification->data['url']) && $notification->data['url'] ? 'View &rarr;' : '' }}</span>
                                </span>
                            </button>
                        </form>
                    @empty
                        <p class="px-5 py-6 text-center text-sm text-gray-500">No notifications yet. We'll let you know when a request is approved or ready.</p>
                    @endforelse
                </div>
                @if($unreadNotificationCount)
                    <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/60">
                        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="text-xs font-medium text-brand-700 hover:underline">Show only unread ({{ $unreadNotificationCount }}) &rarr;</a>
                    </div>
                @endif
            </section>

            {{-- Announcements --}}
            <section aria-labelledby="announcements-heading" class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 id="announcements-heading" class="font-semibold text-gray-900">Announcements</h2>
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
            </section>
        </div>
    </div>
</div>
@endsection

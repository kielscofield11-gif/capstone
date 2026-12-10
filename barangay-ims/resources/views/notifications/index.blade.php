@php
    $isClient = auth()->user()?->role === \App\Models\User::ROLE_CLIENT;
@endphp
@extends($isClient ? 'layouts.client' : 'layouts.app')
@section('title', 'Notifications')
@section('header', 'Notifications')
@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">{{ $isClient ? 'Notifications' : 'Operational reminders' }}</h1>
            <p class="text-sm text-gray-500 mt-0.5">
                {{ $unreadCount ?? $notifications->whereNull('read_at')->count() }} unread
                @if(($totalCount ?? $notifications->total() ?? 0) > 0)
                    · {{ $totalCount ?? $notifications->total() }} total
                @endif
            </p>
        </div>
        @if($isClient)
            <a href="{{ route('portal.dashboard') }}" class="text-sm font-medium text-brand-700 hover:underline">&larr; Back to dashboard</a>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter notifications">
        <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
           class="px-4 py-2 rounded-full text-sm font-medium border transition-colors inline-flex items-center gap-1.5 {{ ($filter ?? 'all') === 'all' ? 'bg-brand-800 border-brand-800 text-white' : 'bg-white border-gray-200 text-gray-600 hover:border-brand-300 hover:text-brand-800' }}"
           @if(($filter ?? 'all') === 'all') aria-current="true" @endif>
            All
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ ($filter ?? 'all') === 'all' ? 'bg-white text-brand-800' : 'bg-gray-100 text-gray-600' }}">{{ $totalCount ?? $notifications->total() }}</span>
        </a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
           class="px-4 py-2 rounded-full text-sm font-medium border transition-colors inline-flex items-center gap-1.5 {{ ($filter ?? 'all') === 'unread' ? 'bg-brand-800 border-brand-800 text-white' : 'bg-white border-gray-200 text-gray-600 hover:border-brand-300 hover:text-brand-800' }}"
           @if(($filter ?? 'all') === 'unread') aria-current="true" @endif>
            Unread
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ ($filter ?? 'all') === 'unread' ? 'bg-white text-brand-800' : 'bg-gray-100 text-gray-600' }}">{{ $unreadCount ?? 0 }}</span>
        </a>
        @if(($unreadCount ?? 0) > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}" class="ml-auto">
                @csrf
                @method('PATCH')
                <button type="submit" class="min-h-11 px-3 text-sm font-medium text-brand-700 hover:underline">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="divide-y divide-gray-100">
            @forelse($notifications as $notification)
                @php
                    $event = $notification->data['event'] ?? null;
                    $iconClass = match ($event) {
                        'approved' => 'bg-blue-100 text-blue-700',
                        'released' => 'bg-emerald-100 text-emerald-700',
                        'cancelled' => 'bg-gray-100 text-gray-500',
                        default => 'bg-brand-50 text-brand-700',
                    };
                @endphp
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="{{ $notification->read_at ? 'bg-white' : 'bg-blue-50/50' }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full text-left px-5 py-4 hover:bg-gray-50/70 transition-colors break-anywhere">
                        <span class="flex items-start gap-3">
                            <span class="mt-0.5 w-9 h-9 shrink-0 rounded-full flex items-center justify-center {{ $iconClass }}">
                                @if($event === 'released')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @elseif($event === 'approved')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                @elseif($event === 'cancelled')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @else
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-start justify-between gap-2">
                                    <span class="font-medium text-gray-900">{{ $notification->data['title'] ?? 'Reminder' }}</span>
                                    @unless($notification->read_at)
                                        <span class="mt-1 w-2 h-2 rounded-full bg-blue-600 shrink-0" aria-label="Unread"></span>
                                    @endunless
                                </span>
                                <span class="block mt-1 text-sm text-gray-600">{{ $notification->data['message'] ?? '' }}</span>
                                <span class="block mt-1.5 text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }} · {{ $notification->created_at->format('M d, Y h:i A') }}</span>
                                @if(isset($notification->data['url']) && $notification->data['url'])
                                    <span class="block mt-1 text-xs font-medium text-brand-700">Tap to view &rarr;</span>
                                @endif
                            </span>
                        </span>
                    </button>
                </form>
            @empty
                <div class="p-10 text-center">
                    <p class="text-sm text-gray-500">
                        @if(($filter ?? 'all') === 'unread')
                            No unread notifications. You're all caught up.
                        @else
                            No notifications yet.
                        @endif
                    </p>
                    @if(($filter ?? 'all') === 'unread')
                        <a href="{{ route('notifications.index') }}" class="inline-block mt-3 text-sm font-medium text-brand-700 hover:underline">View all notifications</a>
                    @elseif($isClient)
                        <a href="{{ route('portal.dashboard') }}" class="inline-block mt-3 text-sm font-medium text-brand-700 hover:underline">Back to your dashboard</a>
                    @endif
                </div>
            @endforelse
        </div>
        @if($notifications->hasPages())
            <div class="p-4 border-t border-gray-100">{{ $notifications->links() }}</div>
        @endif
    </div>
</div>
@endsection

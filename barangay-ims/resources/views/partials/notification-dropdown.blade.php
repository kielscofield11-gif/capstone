@php
    $dark = $dark ?? false;
    $buttonClasses = $dark
        ? 'text-brand-200 hover:bg-brand-800 hover:text-white'
        : 'text-gray-500 hover:bg-gray-100';
    $badgeClasses = 'absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center';
@endphp

<div x-data="{ noticesOpen: false }" class="relative">
    <button @click="noticesOpen = !noticesOpen" :aria-expanded="noticesOpen" class="relative min-w-11 min-h-11 inline-flex items-center justify-center rounded-lg {{ $buttonClasses }}" aria-label="Notifications">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        @if(auth()->user()->unreadNotifications()->count())<span class="{{ $badgeClasses }}">{{ min(auth()->user()->unreadNotifications()->count(), 99) }}</span>@endif
    </button>
    <div x-show="noticesOpen" x-cloak @click.outside="noticesOpen=false" class="absolute right-0 mt-2 w-[min(22rem,calc(100vw-2rem))] bg-white rounded-xl shadow-lg border border-gray-100 z-50 overflow-hidden">
        <div class="px-4 py-3 border-b flex justify-between"><span class="font-semibold text-sm">Notifications</span><a href="{{ route('notifications.index') }}" class="text-xs text-brand-700">View all</a></div>
        @forelse(auth()->user()->notifications()->latest()->take(5)->get() as $notification)
        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf @method('PATCH')<button class="min-h-11 w-full text-left px-4 py-3 border-b border-gray-50 hover:bg-gray-50 {{ $notification->read_at ? '' : 'bg-blue-50/50' }}"><span class="block text-sm font-medium text-gray-800 break-anywhere">{{ $notification->data['title'] ?? 'Reminder' }}</span><span class="block text-xs text-gray-500 break-anywhere">{{ $notification->data['message'] ?? '' }}</span></button></form>
        @empty <p class="px-4 py-6 text-center text-sm text-gray-500">No notifications.</p> @endforelse
    </div>
</div>

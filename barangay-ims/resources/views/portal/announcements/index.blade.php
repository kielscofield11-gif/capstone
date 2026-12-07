@extends('layouts.client')
@section('title', 'Announcements')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Announcements</h1>
        <p class="text-sm text-gray-500">News and advisories from the barangay office</p>
    </div>

    <div class="space-y-3">
        @forelse($announcements as $announcement)
            <a href="{{ route('portal.announcements.show', $announcement) }}" class="block bg-white rounded-xl border border-gray-100 shadow-sm p-5 hover:border-brand-200 hover:shadow transition-all">
                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-brand-50 text-brand-800 font-medium">{{ \App\Models\Announcement::CATEGORIES[$announcement->category] ?? ucfirst($announcement->category) }}</span>
                    <span>{{ $announcement->published_at?->format('F d, Y') }}</span>
                </div>
                <h2 class="mt-2 font-semibold text-gray-900">{{ $announcement->title }}</h2>
                <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ $announcement->body }}</p>
            </a>
        @empty
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-5 py-12 text-center">
                <p class="text-sm text-gray-500">No announcements right now. Check back soon.</p>
            </div>
        @endforelse
    </div>

    @if($announcements->hasPages())
        <div>{{ $announcements->links() }}</div>
    @endif
</div>
@endsection

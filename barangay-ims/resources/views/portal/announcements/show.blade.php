@extends('layouts.client')
@section('title', $announcement->title)

@section('content')
<div class="max-w-3xl mx-auto">
    <a href="{{ route('portal.announcements.index') }}" class="text-sm text-brand-700 hover:underline">&larr; All announcements</a>
    <article class="mt-3 bg-white rounded-xl border border-gray-100 shadow-sm p-6 sm:p-8">
        <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-brand-50 text-brand-800 font-medium">{{ \App\Models\Announcement::CATEGORIES[$announcement->category] ?? ucfirst($announcement->category) }}</span>
            <span>{{ $announcement->published_at?->format('F d, Y') }}</span>
        </div>
        <h1 class="mt-3 text-2xl font-bold text-gray-900 break-anywhere">{{ $announcement->title }}</h1>
        <div class="mt-4 text-sm sm:text-base text-gray-700 leading-relaxed whitespace-pre-line break-anywhere">{{ $announcement->body }}</div>
    </article>
</div>
@endsection

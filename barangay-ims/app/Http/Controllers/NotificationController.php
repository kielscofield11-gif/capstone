<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'filter' => 'nullable|in:all,unread',
        ]);
        $filter = $validated['filter'] ?? 'all';

        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();
        $totalCount = $user->notifications()->count();

        $notifications = $user->notifications()
            ->when($filter === 'unread', fn ($q) => $q->unread())
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('notifications.index', compact('notifications', 'filter', 'unreadCount', 'totalCount'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $url = $item->data['url'] ?? null;

        if (is_string($url) && $url !== '' && $this->isInternalUrl($url)) {
            return redirect()->to($url);
        }

        return redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('success', 'All notifications marked as read.');
    }

    private function isInternalUrl(string $url): bool
    {
        // Backslashes are normalized to slashes by browsers, so `\/evil.com`
        // would be treated as a protocol-relative `//evil.com` redirect.
        if (str_contains($url, '\\')) {
            return false;
        }

        // Allow only relative paths, rejecting protocol-relative URLs.
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['host'])) {
            return false;
        }

        // Reject userinfo tricks such as `https://app.test@evil.com`.
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $appHost = parse_url(config('app.url'), PHP_URL_HOST);

        return $appHost !== null && strtolower($parts['host']) === strtolower($appHost);
    }
}

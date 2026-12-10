<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Barangay Concepcion Resident Portal">
    <meta name="theme-color" content="#1e3a5f">
    <title>@yield('title', 'Resident Portal') — Barangay Concepcion</title>
    <link rel="icon" type="image/png" href="/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e3a5f',
                            900: '#172e46',
                            950: '#0f1f30',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        @media print { .no-print { display: none !important; } body { background: white !important; } }
        .break-anywhere { overflow-wrap: anywhere; word-break: break-word; }
        :focus-visible { outline: 3px solid #93c5fd; outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-gray-50 font-sans antialiased text-gray-900">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:px-4 focus:py-2 focus:bg-white focus:border focus:border-gray-300 focus:rounded-lg focus:shadow-lg focus:text-brand-800">
        Skip to main content
    </a>

    @php
        $navLink = function (string|array $patterns, string $routeName, string $label) {
            $patterns = (array) $patterns;
            $active = request()->routeIs(...$patterns);
            $classes = $active
                ? 'bg-brand-800 text-white'
                : 'text-brand-100 hover:bg-brand-800 hover:text-white';
            return '<a href="' . route($routeName) . '" class="px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors ' . $classes . '"' . ($active ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
        };
    @endphp

    <header class="bg-brand-900 border-b border-brand-800 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-16 gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="/images/logo.png" alt="Barangay Logo" class="w-9 h-9 shrink-0 object-contain bg-white rounded p-1">
                    <div class="min-w-0">
                        <a href="{{ route('portal.dashboard') }}" class="block text-sm font-bold text-white leading-tight truncate">Barangay Concepcion</a>
                        <p class="text-[11px] text-brand-300 leading-tight truncate">Resident Portal</p>
                    </div>
                </div>

                <div class="flex items-center gap-1 sm:gap-2">
                    @include('partials.notification-dropdown', ['dark' => true])

                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center gap-2 px-2 sm:px-3 py-2 rounded-lg hover:bg-brand-800 transition-colors" aria-haspopup="true" :aria-expanded="open">
                            <div class="w-8 h-8 rounded-full bg-brand-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                {{ substr(auth()->user()->name, 0, 2) }}
                            </div>
                            <div class="hidden sm:block text-left">
                                <p class="text-sm font-medium text-white leading-tight max-w-[10rem] truncate">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] text-brand-300">Resident Client</p>
                            </div>
                            <svg class="w-4 h-4 text-brand-300 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open" @click.outside="open = false" @keydown.escape.window="open = false"
                             class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-gray-100 py-1 z-50"
                             x-cloak role="menu">
                            <a href="{{ route('portal.requests.index') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50" role="menuitem">My Requests</a>
                            <a href="{{ route('notifications.index') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50" role="menuitem">
                                Notifications
                                @if(auth()->user()->unreadNotifications()->count())
                                    <span class="ml-auto min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold inline-flex items-center justify-center">{{ min(auth()->user()->unreadNotifications()->count(), 99) }}</span>
                                @endif
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50" role="menuitem">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <nav class="flex items-center gap-1 sm:gap-2 pb-3 overflow-x-auto whitespace-nowrap" aria-label="Portal navigation">
                {!! $navLink('portal.dashboard', 'portal.dashboard', 'Dashboard') !!}
                {!! $navLink(['portal.requests.index', 'portal.requests.show', 'portal.requests.cancel'], 'portal.requests.index', 'My Requests') !!}
                {!! $navLink('portal.requests.create', 'portal.requests.create', 'New Request') !!}
                {!! $navLink('portal.announcements.*', 'portal.announcements.index', 'Announcements') !!}
                @php $notifActive = request()->routeIs('notifications.*'); $unreadCount = auth()->user()->unreadNotifications()->count(); @endphp
                <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ $notifActive ? 'bg-brand-800 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}" @if($notifActive) aria-current="page" @endif>
                    Notifications
                    @if($unreadCount)
                        <span class="min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold inline-flex items-center justify-center" aria-label="{{ $unreadCount }} unread">{{ min($unreadCount, 99) }}</span>
                    @endif
                </a>
            </nav>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
        @if(session('success'))
            <x-toast type="success" :message="session('success')" />
        @endif
        @if(session('error'))
            <x-toast type="error" :message="session('error')" />
        @endif
        @if(session('warning'))
            <x-toast type="warning" :message="session('warning')" />
        @endif
        @if(session('info'))
            <x-toast type="info" :message="session('info')" />
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-400 no-print">
        &copy; {{ date('Y') }} Barangay Concepcion Information Management System. All rights reserved.
    </footer>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @include('partials.submit-loading')
    @stack('scripts')
</body>
</html>

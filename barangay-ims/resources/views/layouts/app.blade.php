<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Barangay Concepcion Information Management System">
    <meta name="theme-color" content="#1e3a5f">
    <title>@yield('title', 'Dashboard') — Barangay Concepcion</title>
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
                    animation: {
                        'fade-in': 'fadeIn 0.2s ease-out',
                        'slide-up': 'slideUp 0.3s ease-out',
                    },
                    keyframes: {
                        fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                        slideUp: { '0%': { transform: 'translateY(10px)', opacity: '0' }, '100%': { transform: 'translateY(0)', opacity: '1' } },
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        .sidebar-transition { transition: transform 0.3s ease-in-out; }
        @media print { .no-print { display: none !important; } body { background: white !important; } }
        .responsive-table { overflow-x: auto; overscroll-behavior-inline: contain; -webkit-overflow-scrolling: touch; }
        .responsive-table table { min-width: 38rem; }
        .break-anywhere { overflow-wrap: anywhere; word-break: break-word; }
        :focus-visible { outline: 3px solid #93c5fd; outline-offset: 2px; }
        @media (max-width: 767px) {
            .responsive-table { margin-inline: -1px; }
            .responsive-table td a[aria-label], .responsive-table td button[aria-label] { min-width: 2.75rem; min-height: 2.75rem; display: inline-flex; align-items: center; justify-content: center; }
            input, select, textarea { font-size: 16px !important; }
        }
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

    @auth
        <div x-data="{ sidebarOpen: false, darkMode: localStorage.getItem('darkMode') === 'true' }" x-init="darkMode ? document.documentElement.classList.add('dark') : document.documentElement.classList.remove('dark')" class="min-h-screen flex">
            @include('partials.sidebar')

            <div class="flex-1 flex flex-col min-w-0">
                @include('partials.header')

                <main id="main-content" tabindex="-1" class="flex-1 min-w-0 overflow-x-hidden p-3 sm:p-4 md:p-6 lg:p-8">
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

                <footer class="bg-white border-t px-4 md:px-6 py-3 text-xs sm:text-sm text-gray-400 no-print break-anywhere">
                    &copy; {{ date('Y') }} Barangay Concepcion Information Management System. All rights reserved.
                </footer>
            </div>
        </div>
    @endauth

    @auth
        <x-modal name="deleteModal" title="Delete Record" :confirm-text="'Delete'" :method="'DELETE'">
            Are you sure you want to delete this record? This action cannot be undone.
        </x-modal>
    @endauth

    @guest
        @yield('content')
    @endguest

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @include('partials.submit-loading')
    <script>
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('[x-data]').forEach(el => {
                    if (el.__x) el.__x.$data.show = false;
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SIMS Baitul Makmur">
    <meta name="theme-color" content="#F58222">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-bmos-new.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-bmos-new.jpg') }}">
    <title>{{ $title ?? 'Sistem Informasi Manajemen Sekolah — Portal Baitul Makmur' }}</title>

    <style>
        body {
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }
        @media (max-width: 768px) {
            input, select, textarea {
                font-size: 16px !important;
            }
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .overflow-x-auto {
            -webkit-overflow-scrolling: touch;
        }
        .overflow-x-auto::-webkit-scrollbar,
        .custom-scrollbar::-webkit-scrollbar {
            height: 5px;
            width: 5px;
        }
        .overflow-x-auto::-webkit-scrollbar-thumb,
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: rgba(148, 163, 184, 0.45);
            border-radius: 9999px;
        }
        .overflow-x-auto::-webkit-scrollbar-track,
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
    </style>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    fontFamily: {
                        sans: ['"DM Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                        display: ['"Sora"', '"DM Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace']
                    }
                }
            };
        </script>
    @endif
    @include('components.bmos-styles')
    @livewireStyles
</head>
<body class="bmos-portal min-h-screen flex flex-col pt-[env(safe-area-inset-top,0px)] pb-[env(safe-area-inset-bottom,0px)]">

    <header class="bmos-portal-header">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="bmos-portal-header-row flex items-center justify-between gap-2 sm:gap-4">
                <a href="{{ route('portal.dashboard') }}" class="bmos-brand min-w-0">
                    <span class="bmos-brand-mark">
                        <img src="{{ asset('images/logo-bmos-new.jpg') }}" alt="" />
                    </span>
                    <span class="bmos-brand-name">
                        <strong>Baitul Makmur</strong>
                        <small>
                            @if(auth()->check() && auth()->user()->hasRole('siswa') && !auth()->user()->hasRole('orang_tua'))
                                Portal Siswa
                            @else
                                Portal Orang Tua &amp; Wali
                            @endif
                        </small>
                    </span>
                </a>

                @auth
                <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                    <span class="hidden sm:block max-w-[180px] truncate text-sm font-semibold text-slate-700">
                        {{ auth()->user()->name }}
                    </span>

                    <form method="POST" action="{{ route('filament.staff.auth.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            aria-label="Keluar dari portal"
                            class="bmos-portal-logout"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1 w-full">
        {{ $slot }}
    </main>

    <footer class="bmos-portal-footer border-t mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-bmos-new.jpg') }}" alt="LPI Baitul Makmur" class="h-7 w-auto object-contain rounded-md" />
                <div class="text-xs text-slate-600">
                    <span class="font-bold text-slate-800 block">Sistem Informasi Manajemen Sekolah</span>
                    <span>LPI Baitul Makmur — Mendidik Dengan Al-Qur'an, Menyiapkan Masa Depan</span>
                </div>
            </div>
            <div class="text-xs text-slate-500 font-medium">
                &copy; {{ date('Y') }} LPI Baitul Makmur. Hak Cipta Dilindungi.
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SIMS Baitul Makmur">
    <meta name="theme-color" content="#FF8200">
    <title>{{ $title ?? 'Sistem Informasi Manajemen Sekolah — Portal Baitul Makmur' }}</title>

    <!-- Fonts: Plus Jakarta Sans (Sesuai Branding Utama Sistem) -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }
        @media (max-width: 768px) {
            input, select, textarea {
                font-size: 16px !important;
            }
        }
        .portal-brand-text {
            background: linear-gradient(135deg, #D84315 0%, #FF8200 50%, #FFA040 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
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
    @endif
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-gradient-to-br from-orange-50/50 via-slate-50 to-emerald-50/50 text-slate-800 pt-[env(safe-area-inset-top,0px)] pb-[env(safe-area-inset-bottom,0px)]">

    <!-- Navbar Resmi Sistem Informasi Manajemen Sekolah -->
    <header class="sticky top-0 z-50 bg-white/92 backdrop-blur-xl border-b border-orange-100/90 shadow-[0_4px_20px_-6px_rgba(255,130,0,0.12)]">
        <!-- Top Gradient Accent Strip -->
        <div class="h-1 w-full bg-gradient-to-r from-[#D84315] via-[#FF8200] to-emerald-500"></div>

        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16 sm:h-[72px] gap-2 sm:gap-4">
                <!-- Left: Logo Sistem Informasi Manajemen Sekolah -->
                <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-2.5 sm:gap-3.5 min-w-0 group">
                    <div class="bg-white px-2 py-1 sm:px-2.5 sm:py-1.5 rounded-xl border border-orange-100 shadow-sm group-hover:shadow-md group-hover:border-orange-200 transition-all shrink-0 flex items-center justify-center">
                        <img
                            src="{{ asset('images/logo-bmos-new.jpg') }}"
                            alt="Logo Sistem Informasi Manajemen LPI Baitul Makmur"
                            class="h-7 sm:h-9 w-auto object-contain"
                        />
                    </div>
                    <div class="min-w-0 leading-tight">
                        <div class="portal-brand-text font-extrabold text-[11px] sm:text-sm md:text-[15px] uppercase tracking-wide truncate">
                            Sistem Informasi Manajemen
                        </div>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] sm:text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                @if(auth()->check() && auth()->user()->hasRole('siswa') && !auth()->user()->hasRole('orang_tua'))
                                    Portal Siswa
                                @else
                                    Portal Orang Tua &amp; Wali
                                @endif
                            </span>
                        </div>
                    </div>
                </a>

                <!-- Right: User Profile & Logout -->
                @auth
                <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                    <div class="flex items-center gap-2 bg-slate-50 hover:bg-orange-50/60 border border-slate-200/80 px-2 py-1 sm:px-3 sm:py-1.5 rounded-full transition">
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-gradient-to-br from-[#FF8200] to-[#D84315] text-white flex items-center justify-center text-[11px] sm:text-xs font-extrabold shadow-xs shrink-0">
                            {{ strtoupper(substr(auth()->user()->name ?? 'W', 0, 1)) }}
                        </div>
                        <div class="hidden sm:block max-w-[180px] truncate">
                            <span class="text-xs sm:text-sm font-bold text-slate-700 block truncate">
                                {{ auth()->user()->name }}
                            </span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('filament.staff.auth.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar dari Portal"
                            class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-rose-600 hover:text-white bg-rose-50 hover:bg-rose-600 border border-rose-200 hover:border-rose-600 px-2.5 py-1.5 sm:px-3.5 sm:py-2 rounded-xl transition-all active:scale-95 shadow-2xs cursor-pointer"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

    <!-- Main Content -->
    <main class="flex-1 w-full">
        {{ $slot }}
    </main>

    <!-- Branded Footer -->
    <footer class="bg-white/90 backdrop-blur-sm border-t border-orange-100/80 mt-10 sm:mt-14 py-6 sm:py-8">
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

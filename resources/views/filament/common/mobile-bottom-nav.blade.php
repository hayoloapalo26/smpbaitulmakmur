@php
    $user = auth()->user();
    if (!$user) return;

    $currentRoute = request()->route()?->getName() ?? '';
    $path = request()->path();

    $isYayasan = str_starts_with($path, 'yayasan');
    $isPiketDuty = $user->isPiketToday() || $user->hasAnyRole(['waka_kesiswaan', 'kepala_sekolah', 'superadmin', 'guru_piket']);
    $isPiketPage = str_contains($currentRoute, 'piket') || 
                   str_contains($currentRoute, 'daily-attendances') || 
                   str_contains($currentRoute, 'absensi-manual') || 
                   str_contains($currentRoute, 'attribute-violations') ||
                   str_contains($currentRoute, 'duty-schedule') ||
                   str_contains($currentRoute, 'duty-swap');
@endphp

{{-- FLOATING WHATSAPP CP BUTTON (HANYA UNTUK USER LOGIN, TIDAK DI LOGIN PAGE) --}}
@include('filament.common.whatsapp-help-button')

{{-- ========================================================
     UNIVERSAL MOBILE BOTTOM NAVIGATION (ANDROID & IOS)
     Only rendered on mobile screen width (< md:hidden)
     ======================================================== --}}
<nav class="fixed bottom-0 inset-x-0 z-40 md:hidden bg-white/95 dark:bg-gray-900/95 backdrop-blur-xl border-t border-gray-200/90 dark:border-gray-800 shadow-[0_-8px_25px_rgba(0,0,0,0.08)] pb-[env(safe-area-inset-bottom,0.5rem)] pt-1 select-none touch-manipulation">
    <div class="flex items-center justify-around h-15 px-2 max-w-lg mx-auto">

        @if($isYayasan)
            {{-- ====== YAYASAN PANEL BOTTOM SHORTCUTS ====== --}}
            {{-- 1. Dashboard Yayasan --}}
            <a href="/yayasan" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ $path === 'yayasan' ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ $path === 'yayasan' ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-home" class="w-5 h-5 {{ $path === 'yayasan' ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Dasbor</span>
            </a>

            {{-- 2. Progres Lembaga --}}
            <a href="/yayasan/institution-progress" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($path, 'institution-progress') ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($path, 'institution-progress') ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-building-office-2" class="w-5 h-5 {{ str_contains($path, 'institution-progress') ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Lembaga</span>
            </a>

            {{-- 3. Center: SPP Siswa --}}
            <a href="/yayasan/kelola-spp-siswas" 
               class="flex flex-col items-center justify-center -mt-5 relative z-10 group active:scale-90 transition-transform">
                <div class="w-13 h-13 rounded-full flex items-center justify-center shadow-lg bg-gradient-to-tr from-primary-600 to-amber-500 text-white ring-4 ring-white dark:ring-gray-900 shadow-primary-500/30">
                    <x-filament::icon icon="heroicon-o-credit-card" class="w-7 h-7" />
                </div>
                <span class="text-[10px] font-bold tracking-tight mt-1 text-gray-800 dark:text-gray-200 truncate">SPP Siswa</span>
            </a>

            {{-- 4. Instruksi Yayasan --}}
            <a href="/yayasan/instruksi-yayasan" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($path, 'instruksi-yayasan') ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($path, 'instruksi-yayasan') ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-megaphone" class="w-5 h-5 {{ str_contains($path, 'instruksi-yayasan') ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Instruksi</span>
            </a>

        @elseif($isPiketPage || ($isPiketDuty && str_contains($currentRoute, 'piket')))
            {{-- ====== MODE PIKET AKTIF ====== --}}
            {{-- 1. Dasbor Piket --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.piket-dashboard') ? route('filament.staff.pages.piket-dashboard') : url('/staff/piket-dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'piket-dashboard') ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'piket-dashboard') ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-shield-check" class="w-5 h-5 {{ str_contains($currentRoute, 'piket-dashboard') ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Dasbor</span>
            </a>

            {{-- 2. Jadwal Piket Guru --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.duty-schedules.index') ? route('filament.staff.resources.duty-schedules.index') : url('/staff/duty-schedules') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'duty-schedule') ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'duty-schedule') ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="w-5 h-5 {{ str_contains($currentRoute, 'duty-schedule') ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Jadwal</span>
            </a>

            {{-- 3. Center Elevated: Presensi Manual --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.absensi-manual') ? route('filament.staff.pages.absensi-manual') : url('/staff/absensi-manual') }}" 
               class="flex flex-col items-center justify-center -mt-5 relative z-10 group active:scale-90 transition-transform">
                <div class="w-13 h-13 rounded-full flex items-center justify-center shadow-lg transition-transform duration-150 {{ str_contains($currentRoute, 'absensi-manual') ? 'bg-gradient-to-tr from-emerald-600 to-teal-500 text-white ring-4 ring-emerald-100 dark:ring-emerald-950/80 shadow-emerald-500/30' : 'bg-gradient-to-tr from-emerald-600 to-teal-500 text-white ring-4 ring-white dark:ring-gray-900 shadow-emerald-500/30' }}">
                    <x-filament::icon icon="heroicon-o-clipboard-document-check" class="w-7 h-7" />
                </div>
                <span class="text-[10px] font-bold tracking-tight mt-1 text-gray-800 dark:text-gray-200 truncate">Manual</span>
            </a>

            {{-- 4. Pelanggaran Atribut --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.attribute-violations.index') ? route('filament.staff.resources.attribute-violations.index') : url('/staff/attribute-violations') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'attribute-violations') ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'attribute-violations') ? 'bg-rose-50 dark:bg-rose-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="w-5 h-5 {{ str_contains($currentRoute, 'attribute-violations') ? 'text-rose-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Atribut</span>
            </a>

            {{-- 5. Jadwal Piket --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.duty-schedules.index') ? route('filament.staff.resources.duty-schedules.index') : url('/staff/duty-schedules') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'duty-schedules') ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'duty-schedules') ? 'bg-indigo-50 dark:bg-indigo-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="w-5 h-5 {{ str_contains($currentRoute, 'duty-schedules') ? 'text-indigo-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Jadwal</span>
            </a>

        @elseif(method_exists($user, 'isPureQuranTeacher') ? $user->isPureQuranTeacher() : $user->hasRole('guru_alquran'))
            {{-- ====== MODE KHUSUS GURU AL-QUR'AN MURNI (TANPA JURNAL MENGAJAR MAPEL) ====== --}}
            {{-- 1. Dasbor Guru Al-Qur'an --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.dashboard') ? route('filament.staff.pages.dashboard') : url('/staff') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'bg-emerald-50 dark:bg-emerald-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-home" class="w-5 h-5 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-emerald-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Dasbor</span>
            </a>

            {{-- 2. Capaian Hafalan Quran --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.quran-achievements.index') ? route('filament.staff.resources.quran-achievements.index') : url('/staff/quran-achievements') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'quran-achievements') ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'quran-achievements') ? 'bg-emerald-50 dark:bg-emerald-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-book-open" class="w-5 h-5 {{ str_contains($currentRoute, 'quran-achievements') ? 'text-emerald-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Capaian</span>
            </a>

            {{-- 3. Center Elevated: Setoran Quran --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.quran-achievements.index') ? route('filament.staff.resources.quran-achievements.index', ['open_batch' => 1]) : url('/staff/quran-achievements?open_batch=1') }}" 
               class="flex flex-col items-center justify-center -mt-5 relative z-10 group active:scale-90 transition-transform">
                <div class="w-13 h-13 rounded-full flex items-center justify-center shadow-lg bg-gradient-to-tr from-emerald-600 to-teal-500 text-white ring-4 ring-white dark:ring-gray-900 shadow-emerald-500/30">
                    <x-filament::icon icon="heroicon-o-pencil-square" class="w-7 h-7" />
                </div>
                <span class="text-[10px] font-bold tracking-tight mt-1 text-gray-800 dark:text-gray-200 truncate">Setoran</span>
            </a>

            {{-- 4. Riwayat Presensi Mengajar --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.teacher-attendances.index') ? route('filament.staff.resources.teacher-attendances.index') : url('/staff/teacher-attendances') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'teacher-attendances') ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'teacher-attendances') ? 'bg-emerald-50 dark:bg-emerald-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-check-circle" class="w-5 h-5 {{ str_contains($currentRoute, 'teacher-attendances') ? 'text-emerald-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Presensi</span>
            </a>

            {{-- 5. Ranking Tahfidz --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.tahfidz-ranking') ? route('filament.staff.pages.tahfidz-ranking') : url('/staff/tahfidz-ranking') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'tahfidz-ranking') ? 'text-amber-600 dark:text-amber-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'tahfidz-ranking') ? 'bg-amber-50 dark:bg-amber-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-trophy" class="w-5 h-5 {{ str_contains($currentRoute, 'tahfidz-ranking') ? 'text-amber-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Ranking</span>
            </a>

        @elseif($user->hasRole('kepala_sekolah'))
            {{-- ====== MODE KHUSUS KEPALA SEKOLAH ====== --}}
            {{-- 1. Dasbor Utama --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.dashboard') ? route('filament.staff.pages.dashboard') : url('/staff') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-home" class="w-5 h-5 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Dasbor</span>
            </a>

            {{-- 2. 9 Pilar Manajemen --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.pilar-manajemen-dashboard') ? route('filament.staff.pages.pilar-manajemen-dashboard') : url('/staff/pilar-manajemen-dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'pilar-manajemen') ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'pilar-manajemen') ? 'bg-indigo-50 dark:bg-indigo-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-chart-pie" class="w-5 h-5 {{ str_contains($currentRoute, 'pilar-manajemen') ? 'text-indigo-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">9 Pilar</span>
            </a>

            {{-- 3. Center Elevated: Penilaian Guru (Bulanan) --}}
            @php
                $kepsekEvalUrl = \Illuminate\Support\Facades\Route::has('filament.staff.resources.penilaian-kinerja-guru-kepala-sekolah.index')
                    ? route('filament.staff.resources.penilaian-kinerja-guru-kepala-sekolah.index')
                    : (\Illuminate\Support\Facades\Route::has('filament.staff.resources.principal-teacher-evaluations.index')
                        ? route('filament.staff.resources.principal-teacher-evaluations.index')
                        : url('/staff/penilaian-kinerja-guru-kepala-sekolah'));
            @endphp
            <a href="{{ $kepsekEvalUrl }}" 
               class="flex flex-col items-center justify-center -mt-5 relative z-10 group active:scale-90 transition-transform">
                <div class="w-13 h-13 rounded-full flex items-center justify-center shadow-lg bg-gradient-to-tr from-primary-600 to-amber-500 text-white ring-4 ring-white dark:ring-gray-900 shadow-primary-500/30">
                    <x-filament::icon icon="heroicon-o-clipboard-document-check" class="w-7 h-7" />
                </div>
                <span class="text-[10px] font-bold tracking-tight mt-1 text-gray-800 dark:text-gray-200 truncate">Nilai Guru</span>
            </a>

            {{-- 4. Ranking KPI Guru --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.teacher-performance-dashboard') ? route('filament.staff.pages.teacher-performance-dashboard') : url('/staff/teacher-performance-dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'teacher-performance') ? 'text-amber-600 dark:text-amber-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'teacher-performance') ? 'bg-amber-50 dark:bg-amber-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-trophy" class="w-5 h-5 {{ str_contains($currentRoute, 'teacher-performance') ? 'text-amber-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Ranking</span>
            </a>

            {{-- 5. Program Kerja / Supervisi --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.work-programs.index') ? route('filament.staff.resources.work-programs.index') : url('/staff/work-programs') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'work-programs') ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'work-programs') ? 'bg-emerald-50 dark:bg-emerald-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-briefcase" class="w-5 h-5 {{ str_contains($currentRoute, 'work-programs') ? 'text-emerald-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Supervisi</span>
            </a>

        @elseif($user->hasRole('guru_ekstrakurikuler'))
            {{-- ====== MODE KHUSUS GURU EKSTRAKURIKULER ====== --}}
            {{-- 1. Dasbor Utama --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.dashboard') ? route('filament.staff.pages.dashboard') : url('/staff') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'bg-indigo-50 dark:bg-indigo-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-home" class="w-5 h-5 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-indigo-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Dasbor</span>
            </a>

            {{-- 2. Jurnal Eskul --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.extracurricular-journals.index') ? route('filament.staff.resources.extracurricular-journals.index') : url('/staff/extracurricular-journals') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'extracurricular-journals') ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'extracurricular-journals') ? 'bg-indigo-50 dark:bg-indigo-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-book-open" class="w-5 h-5 {{ str_contains($currentRoute, 'extracurricular-journals') ? 'text-indigo-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Jurnal</span>
            </a>

            {{-- 3. Center Elevated: Absensi Eskul --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.extracurricular-attendances.index') ? route('filament.staff.resources.extracurricular-attendances.index') : url('/staff/extracurricular-attendances') }}" 
               class="flex flex-col items-center justify-center -mt-5 relative z-10 group active:scale-90 transition-transform">
                <div class="w-13 h-13 rounded-full flex items-center justify-center shadow-lg bg-gradient-to-tr from-indigo-600 to-purple-500 text-white ring-4 ring-white dark:ring-gray-900 shadow-indigo-500/30">
                    <x-filament::icon icon="heroicon-o-clipboard-document-check" class="w-7 h-7" />
                </div>
                <span class="text-[10px] font-bold tracking-tight mt-1 text-gray-800 dark:text-gray-200 truncate">Absensi</span>
            </a>

            {{-- 4. Nilai Eskul --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.resources.extracurricular-grades.index') ? route('filament.staff.resources.extracurricular-grades.index') : url('/staff/extracurricular-grades') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'extracurricular-grades') ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'extracurricular-grades') ? 'bg-indigo-50 dark:bg-indigo-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-academic-cap" class="w-5 h-5 {{ str_contains($currentRoute, 'extracurricular-grades') ? 'text-indigo-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Nilai</span>
            </a>

        @else
            {{-- ====== MODE GURU & STAFF HARIAN ====== --}}
            {{-- 1. Dasbor Utama --}}
            <a href="{{ \Illuminate\Support\Facades\Route::has('filament.staff.pages.dashboard') ? route('filament.staff.pages.dashboard') : url('/staff') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-home" class="w-5 h-5 {{ $currentRoute === 'filament.staff.pages.dashboard' ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Dasbor</span>
            </a>

            {{-- 2. Jurnal Mengajar --}}
            @if(\Illuminate\Support\Facades\Route::has('filament.staff.resources.teaching-journals.index'))
            <a href="{{ route('filament.staff.resources.teaching-journals.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'teaching-journals') ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'teaching-journals') ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-book-open" class="w-5 h-5 {{ str_contains($currentRoute, 'teaching-journals') ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Jurnal</span>
            </a>
            @endif

            {{-- 3. Center Elevated: Presensi Mapel Siswa --}}
            @if(\Illuminate\Support\Facades\Route::has('filament.staff.resources.subject-attendances.index'))
            <a href="{{ route('filament.staff.resources.subject-attendances.index') }}" 
               class="flex flex-col items-center justify-center -mt-5 relative z-10 group active:scale-90 transition-transform">
                <div class="w-13 h-13 rounded-full flex items-center justify-center shadow-lg bg-gradient-to-tr from-primary-600 to-amber-500 text-white ring-4 ring-white dark:ring-gray-900 shadow-primary-500/30">
                    <x-filament::icon icon="heroicon-o-clipboard-document-check" class="w-7 h-7" />
                </div>
                <span class="text-[10px] font-bold tracking-tight mt-1 text-gray-800 dark:text-gray-200 truncate">Presensi</span>
            </a>
            @endif

            {{-- 4. Nilai Siswa --}}
            @if(\Illuminate\Support\Facades\Route::has('filament.staff.resources.grades.index'))
            <a href="{{ route('filament.staff.resources.grades.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'grades') ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'grades') ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-academic-cap" class="w-5 h-5 {{ str_contains($currentRoute, 'grades') ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Nilai</span>
            </a>
            @endif

            {{-- 5. Jadwal Piket Master --}}
            @if(\Illuminate\Support\Facades\Route::has('filament.staff.resources.duty-schedules.index'))
            <a href="{{ route('filament.staff.resources.duty-schedules.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 px-1 transition-all group active:scale-90 {{ str_contains($currentRoute, 'duty-schedules') ? 'text-primary-600 dark:text-primary-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
                <div class="p-1 rounded-xl transition-all {{ str_contains($currentRoute, 'duty-schedules') ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="w-5 h-5 {{ str_contains($currentRoute, 'duty-schedules') ? 'text-primary-600' : '' }}" />
                </div>
                <span class="text-[10px] tracking-tight mt-0.5 truncate">Piket</span>
            </a>
            @endif
        @endif

    </div>
</nav>

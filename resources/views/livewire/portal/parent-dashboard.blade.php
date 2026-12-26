<div class="max-w-7xl mx-auto py-4 sm:py-7 px-3 sm:px-6 lg:px-8 space-y-5 sm:space-y-7">

    <!-- 1. TOP GREETING & CONTROL BAR (CHILD SWITCHER & DATE PICKER) -->
    <div class="bmos-portal-intro p-4 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 sm:gap-5">
            <!-- Greeting & Title -->
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span wire:loading class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                        <svg class="animate-spin h-3 w-3 text-emerald-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Memuat data...
                    </span>
                </div>

                <h1 class="bmos-portal-greeting font-extrabold text-slate-900 tracking-tight leading-snug">
                    Assalamu'alaikum, {{ auth()->user()->name ?? 'Bapak/Ibu Wali Murid' }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">
                    Pantau kehadiran, nilai, karakter, dan capaian Al-Qur'an ananda.
                </p>
            </div>

            <!-- Controls: Child Selector & Date Switcher -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 w-full lg:w-auto shrink-0">
                @if($students->isNotEmpty())
                <div class="relative w-full sm:w-64">
                    <label for="studentSelect" class="sr-only">Pilih Ananda</label>
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#FF8200]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <select
                        wire:model.live="selectedStudentId"
                        id="studentSelect"
                        class="block w-full pl-9 pr-9 py-2.5 text-xs sm:text-sm font-bold text-slate-800 bg-gradient-to-r from-orange-50/70 to-amber-50/40 border border-orange-200 hover:border-orange-300 focus:outline-none focus:ring-2 focus:ring-[#FF8200]/30 focus:border-[#FF8200] rounded-xl appearance-none cursor-pointer shadow-2xs transition"
                    >
                        @foreach($students as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->classroom?->name ?? 'Kelas -' }})</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-[#D84315]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
                @endif

                <!-- Responsive Date Bar -->
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-1.5 bg-slate-100/90 p-1.5 rounded-xl border border-slate-200/80 w-full sm:w-auto">
                    <button
                        type="button"
                        wire:click="setDateToday"
                        aria-pressed="{{ $selectedDate === \Carbon\Carbon::today()->toDateString() ? 'true' : 'false' }}"
                        class="bmos-portal-date-button flex-1 sm:flex-initial"
                    >
                        Hari Ini
                    </button>
                    <button
                        type="button"
                        wire:click="setDateYesterday"
                        aria-pressed="{{ $selectedDate === \Carbon\Carbon::yesterday()->toDateString() ? 'true' : 'false' }}"
                        class="bmos-portal-date-button flex-1 sm:flex-initial"
                    >
                        Kemarin
                    </button>
                    <input
                        type="date"
                        wire:model.live="selectedDate"
                        aria-label="Pilih tanggal pantau"
                        class="w-full sm:w-auto text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-2 sm:py-1.5 focus:outline-none focus:ring-2 focus:ring-[#FF8200]/30 focus:border-[#FF8200] shadow-2xs"
                    >
                </div>
            </div>
        </div>
    </div>

    <!-- EMPTY STATE JIKA BELUM ADA ANAK DIROUTING TU -->
    @if($students->isEmpty())
    <div class="bg-gradient-to-br from-amber-50 to-orange-50/70 border border-amber-200 rounded-2xl sm:rounded-3xl p-6 sm:p-10 text-center space-y-4 shadow-sm">
        <div class="w-16 h-16 bg-gradient-to-br from-[#FF8200] to-[#D84315] text-white rounded-2xl flex items-center justify-center mx-auto shadow-lg shadow-orange-500/20">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </div>
        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Akun Orang Tua Telah Aktif</h3>
        <p class="text-xs sm:text-sm text-slate-600 max-w-lg mx-auto leading-relaxed">
            Akun Anda sudah aktif dan siap digunakan. Saat ini bagian Tata Usaha (TU) sedang memetakan data ananda ke akun Anda. Silakan hubungi Tata Usaha sekolah apabila data ananda belum muncul.
        </p>
    </div>
    @endif

    @if($activeStudent)
    @php
        $arrival = $this->arrivalAttendance;
        $hasArrival = !empty($arrival);
        $waktuMasuk = $arrival?->waktu_kedatangan ? \Carbon\Carbon::parse($arrival->waktu_kedatangan)->format('H:i') : null;

        $dhuhur = $this->dhuhurPrayer;
        $hasDhuhur = !empty($dhuhur);

        $ashar = $this->asharPrayer;
        $hasAshar = !empty($ashar);

        $subjAtts = $this->subjectAttendances;
        $countSubj = $subjAtts->count();
        $countHadirSubj = $subjAtts->where('status', 'hadir')->count();

        $charLogs = $this->characterLogsToday;
        $plusPoints = $charLogs->where('point_change', '>', 0)->sum('point_change');
        $minusPoints = $charLogs->where('point_change', '<', 0)->sum('point_change');
        $totalCharacterPoints = $activeStudent->character_score ?? ($schoolScoreTotal + $homeScoreTotal);

        $violations = $this->violationsToday;
        $countViolations = $violations->count();
        $sikap = $this->sikapPredikat;

        $gradesToday = $this->dailyGradesToday;
        $recentGrades = $this->recentGrades;
        $avgGradeToday = $gradesToday->isNotEmpty() ? round($gradesToday->avg('nilai_akhir'), 1) : null;

        $quranTodayList = $this->quranAchievementsToday;
        $quranToday = $quranTodayList->first() ?: $this->recentQuranAchievements->first();
    @endphp

    <!-- 2. ACTIVE STUDENT HERO BANNER -->
    <div class="bmos-portal-hero overflow-hidden relative text-white p-5 sm:p-7 lg:p-8">
        <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            <!-- Student Profile Info -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 min-w-0 flex-1">
                <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
                    <div class="bmos-portal-avatar w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center text-xl sm:text-2xl font-bold shrink-0">
                            {{ strtoupper(substr($activeStudent->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-white break-words">
                                {{ $activeStudent->name }}
                            </h2>
                            <span class="bmos-portal-class px-2.5 py-0.5 rounded-full text-xs font-bold">
                                {{ $activeStudent->classroom?->name ?? 'Belum ada kelas' }}
                            </span>
                        </div>
                        <div class="bmos-portal-hero-note flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm mt-1.5">
                            <span>NISN: <strong class="text-white">{{ $activeStudent->nisn ?: '-' }}</strong></span>
                            <span class="hidden sm:inline" aria-hidden="true">•</span>
                            <span>Wali Kelas: <strong class="text-white">{{ $activeStudent->classroom?->waliKelas?->name ?? 'Belum ditentukan' }}</strong></span>
                        </div>
                        <div class="bmos-portal-hero-note mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-black/20 border border-white/15 text-[11px] font-semibold">
                            <span>📅</span>
                            <span>Tanggal Pantau: <strong class="text-white">{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('l, d F Y') }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3 Mini Metric Glass Cards inside Hero -->
            <div class="grid grid-cols-3 gap-2.5 sm:gap-3.5 w-full xl:w-auto xl:min-w-[420px]">
                <!-- Akademik & Hadir -->
                <div class="bg-white/12 backdrop-blur-md border border-white/20 rounded-2xl p-3 sm:p-4 flex flex-col justify-between">
                    <span class="bmos-portal-hero-note text-[10px] sm:text-xs font-bold uppercase tracking-wider truncate">Akademik</span>
                    <div class="text-lg sm:text-2xl font-black text-white mt-1">{{ $academicPct }}%</div>
                    <div class="w-full h-1.5 bg-white/20 rounded-full overflow-hidden mt-2">
                        <div class="h-full bg-gradient-to-r from-amber-300 to-[#FF8200] rounded-full" style="width: {{ min(100, max(0, $academicPct)) }}%"></div>
                    </div>
                </div>

                <!-- Skor Karakter -->
                <div class="bg-white/12 backdrop-blur-md border border-white/20 rounded-2xl p-3 sm:p-4 flex flex-col justify-between">
                    <span class="bmos-portal-hero-note text-[10px] sm:text-xs font-bold uppercase tracking-wider truncate">Karakter</span>
                    <div class="text-lg sm:text-2xl font-black text-white mt-1">{{ $totalCharacterPoints }} <span class="text-[11px] font-semibold text-emerald-200">Poin</span></div>
                    <div class="w-full h-1.5 bg-white/20 rounded-full overflow-hidden mt-2">
                        <div class="h-full bg-gradient-to-r from-emerald-300 to-cyan-300 rounded-full" style="width: {{ min(100, max(0, $characterPct)) }}%"></div>
                    </div>
                </div>

                <!-- Predikat Sikap -->
                <div class="bg-white/12 backdrop-blur-md border border-white/20 rounded-2xl p-3 sm:p-4 flex flex-col justify-between">
                    <span class="bmos-portal-hero-note text-[10px] sm:text-xs font-bold uppercase tracking-wider truncate">Nilai Sikap</span>
                    <div class="text-lg sm:text-2xl font-black text-amber-300 mt-1">{{ $sikap['predikat'] }}</div>
                    <span class="text-[10px] text-emerald-100 font-semibold truncate mt-1">
                        {{ $countViolations === 0 ? 'Disiplin Baik' : "{$countViolations} Catatan" }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. 7 KARTU RINGKASAN CEPAT (COLOR-CODED & INTERAKTIF) -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-3 sm:gap-4">

        <!-- 1. Kehadiran Pagi -->
        <button
            type="button"
            wire:click="setActiveTab('presensi')"
            class="text-left group bg-gradient-to-br {{ $hasArrival ? ($arrival->is_late ? 'from-amber-50 to-white border-amber-200' : 'from-emerald-50 to-white border-emerald-200') : 'from-slate-50 to-white border-slate-200' }} rounded-2xl p-3.5 sm:p-4 border shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between min-w-0 cursor-pointer {{ $activeTab === 'presensi' ? 'ring-2 ring-emerald-500/40' : '' }}"
        >
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800 truncate">1. Kehadiran</span>
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm shrink-0 group-hover:scale-110 transition-transform">🕒</span>
                </div>
                <div class="text-sm sm:text-base font-black text-slate-900 break-words leading-tight">
                    {{ $waktuMasuk ? "{$waktuMasuk} WIB" : ($hasArrival ? ucfirst($arrival->status) : 'Belum Scan') }}
                </div>
            </div>
            <div class="mt-2.5">
                @if($hasArrival)
                    @if($arrival->is_late)
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-amber-100 text-amber-800">⚠️ Terlambat</span>
                    @elseif($arrival->status === 'hadir')
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-emerald-100 text-emerald-800">✓ Tepat Waktu</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-sky-100 text-sky-800">{{ ucfirst($arrival->status) }}</span>
                    @endif
                @else
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded-md bg-slate-100 text-slate-600">Menunggu</span>
                @endif
            </div>
        </button>

        <!-- 2. Sholat Dhuhur -->
        <button
            type="button"
            wire:click="setActiveTab('presensi')"
            class="text-left group bg-gradient-to-br {{ $hasDhuhur ? 'from-teal-50 to-white border-teal-200' : 'from-slate-50 to-white border-slate-200' }} rounded-2xl p-3.5 sm:p-4 border shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between min-w-0 cursor-pointer {{ $activeTab === 'presensi' ? 'ring-2 ring-teal-500/40' : '' }}"
        >
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-teal-800 truncate">2. Dhuhur</span>
                    <span class="w-7 h-7 rounded-lg bg-teal-100 text-teal-700 flex items-center justify-center text-sm shrink-0 group-hover:scale-110 transition-transform">🕌</span>
                </div>
                <div class="text-sm sm:text-base font-black text-slate-900 break-words leading-tight">
                    @if($hasDhuhur)
                        {{ $dhuhur->status === 'halangan' ? 'Halangan' : (in_array($dhuhur->status, ['hadir', 'masuk']) ? ($dhuhur->is_khusyu ? 'Tepat Waktu' : 'Masbuk') : ucfirst($dhuhur->status)) }}
                    @else
                        Belum Tercatat
                    @endif
                </div>
            </div>
            <div class="mt-2.5">
                @if($hasDhuhur)
                    @if($dhuhur->status === 'halangan')
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-purple-100 text-purple-800">🌸 Halangan</span>
                    @elseif(in_array($dhuhur->status, ['hadir', 'masuk']))
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md {{ $dhuhur->is_khusyu ? 'bg-teal-100 text-teal-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $dhuhur->is_khusyu ? '✓ Khusyu' : '⏳ Masbuk' }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-rose-100 text-rose-800">{{ ucfirst($dhuhur->status) }}</span>
                    @endif
                @else
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded-md bg-slate-100 text-slate-600">Jadwal Dhuhur</span>
                @endif
            </div>
        </button>

        <!-- 3. Sholat Ashar -->
        <button
            type="button"
            wire:click="setActiveTab('presensi')"
            class="text-left group bg-gradient-to-br {{ $hasAshar ? 'from-cyan-50 to-white border-cyan-200' : 'from-slate-50 to-white border-slate-200' }} rounded-2xl p-3.5 sm:p-4 border shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between min-w-0 cursor-pointer {{ $activeTab === 'presensi' ? 'ring-2 ring-cyan-500/40' : '' }}"
        >
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-cyan-800 truncate">3. Ashar</span>
                    <span class="w-7 h-7 rounded-lg bg-cyan-100 text-cyan-700 flex items-center justify-center text-sm shrink-0 group-hover:scale-110 transition-transform">🕌</span>
                </div>
                <div class="text-sm sm:text-base font-black text-slate-900 break-words leading-tight">
                    @if($hasAshar)
                        {{ $ashar->status === 'halangan' ? 'Halangan' : (in_array($ashar->status, ['hadir', 'masuk']) ? ($ashar->is_khusyu ? 'Tepat Waktu' : 'Masbuk') : ucfirst($ashar->status)) }}
                    @else
                        Belum Tercatat
                    @endif
                </div>
            </div>
            <div class="mt-2.5">
                @if($hasAshar)
                    @if($ashar->status === 'halangan')
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-purple-100 text-purple-800">🌸 Halangan</span>
                    @elseif(in_array($ashar->status, ['hadir', 'masuk']))
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md {{ $ashar->is_khusyu ? 'bg-cyan-100 text-cyan-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $ashar->is_khusyu ? '✓ Khusyu' : '⏳ Masbuk' }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-rose-100 text-rose-800">{{ ucfirst($ashar->status) }}</span>
                    @endif
                @else
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded-md bg-slate-100 text-slate-600">Jadwal Ashar</span>
                @endif
            </div>
        </button>

        <!-- 4. Kehadiran Mapel -->
        <button
            type="button"
            wire:click="setActiveTab('mapel')"
            class="text-left group bg-gradient-to-br {{ $countSubj > 0 ? 'from-sky-50 to-white border-sky-200' : 'from-slate-50 to-white border-slate-200' }} rounded-2xl p-3.5 sm:p-4 border shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between min-w-0 cursor-pointer {{ $activeTab === 'mapel' ? 'ring-2 ring-sky-500/40' : '' }}"
        >
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-800 truncate">4. Mapel</span>
                    <span class="w-7 h-7 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center text-sm shrink-0 group-hover:scale-110 transition-transform">📚</span>
                </div>
                <div class="text-sm sm:text-base font-black text-slate-900 break-words leading-tight">
                    {{ $countSubj > 0 ? "{$countHadirSubj}/{$countSubj} Mapel" : 'Belum Ada' }}
                </div>
            </div>
            <div class="mt-2.5">
                @if($countSubj > 0)
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md {{ $countHadirSubj == $countSubj ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $countHadirSubj == $countSubj ? '✓ Hadir Penuh' : '⚠️ Ada Izin/Absen' }}
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded-md bg-slate-100 text-slate-600">Jurnal KBM</span>
                @endif
            </div>
        </button>

        <!-- 5. Skor Karakter -->
        <button
            type="button"
            wire:click="setActiveTab('karakter')"
            class="text-left group bg-gradient-to-br from-purple-50 to-white border-purple-200 rounded-2xl p-3.5 sm:p-4 border shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between min-w-0 cursor-pointer {{ $activeTab === 'karakter' ? 'ring-2 ring-purple-500/40' : '' }}"
        >
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-purple-800 truncate">5. Karakter</span>
                    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-sm shrink-0 group-hover:scale-110 transition-transform">⭐</span>
                </div>
                <div class="text-sm sm:text-base font-black text-slate-900 break-words leading-tight">
                    {{ $totalCharacterPoints }} Poin
                </div>
            </div>
            <div class="mt-2.5 flex items-center gap-1 flex-wrap">
                @if($plusPoints > 0)
                    <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-emerald-100 text-emerald-800">+{{ $plusPoints }}</span>
                @endif
                @if($minusPoints < 0)
                    <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-rose-100 text-rose-800">{{ $minusPoints }}</span>
                @endif
                @if($plusPoints == 0 && $minusPoints == 0)
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded-md bg-purple-100/70 text-purple-700">Terjaga Baik</span>
                @endif
            </div>
        </button>

        <!-- 6. Pelanggaran / Kedisiplinan -->
        <button
            type="button"
            wire:click="setActiveTab('pelanggaran')"
            class="text-left group bg-gradient-to-br {{ $countViolations > 0 ? 'from-rose-50 to-white border-rose-200' : 'from-emerald-50/70 to-white border-emerald-200' }} rounded-2xl p-3.5 sm:p-4 border shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between min-w-0 cursor-pointer {{ $activeTab === 'pelanggaran' ? 'ring-2 ring-rose-500/40' : '' }}"
        >
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider {{ $countViolations > 0 ? 'text-rose-800' : 'text-emerald-800' }} truncate">6. Pelanggaran</span>
                    <span class="w-7 h-7 rounded-lg {{ $countViolations > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center text-sm shrink-0 group-hover:scale-110 transition-transform">
                        {{ $countViolations > 0 ? '⚠️' : '🛡️' }}
                    </span>
                </div>
                <div class="text-sm sm:text-base font-black text-slate-900 break-words leading-tight">
                    {{ $countViolations > 0 ? "{$countViolations} Catatan" : 'Nihil (0)' }}
                </div>
            </div>
            <div class="mt-2.5">
                @if($countViolations > 0)
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-rose-100 text-rose-800">Perlu Perhatian</span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-emerald-100 text-emerald-800">✓ Sikap {{ $sikap['predikat'] }}</span>
                @endif
            </div>
        </button>

        <!-- 7. Capaian Al-Qur'an (Span 2 cols on mobile 2-col grid, 1 col on xl) -->
        <button
            type="button"
            wire:click="setActiveTab('quran')"
            class="col-span-2 md:col-span-3 lg:col-span-1 text-left group bg-gradient-to-br {{ $quranToday ? 'from-orange-50 to-amber-50/40 border-orange-200' : 'from-slate-50 to-white border-slate-200' }} rounded-2xl p-3.5 sm:p-4 border shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between min-w-0 cursor-pointer {{ $activeTab === 'quran' ? 'ring-2 ring-[#FF8200]/50' : '' }}"
        >
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#D84315] truncate">7. Capaian Qur'an</span>
                    <span class="w-7 h-7 rounded-lg bg-orange-100 text-[#D84315] flex items-center justify-center text-sm shrink-0 group-hover:scale-110 transition-transform">📖</span>
                </div>
                <div class="text-sm sm:text-base font-black text-slate-900 truncate">
                    @if($quranToday)
                        {{ $quranToday->surah_name ?: $quranToday->ziyadah_formatted }}
                    @else
                        Belum Ada Setoran
                    @endif
                </div>
            </div>
            <div class="mt-2.5 flex items-center gap-1.5 flex-wrap">
                @if($quranToday)
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-orange-100 text-[#D84315]">
                        {{ $quranToday->predikat ?: 'Mumtaz' }}
                    </span>
                    @if($avgGradeToday !== null)
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-indigo-100 text-indigo-800">
                            Nilai: {{ $avgGradeToday }}
                        </span>
                    @endif
                @else
                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded-md bg-slate-100 text-slate-600">Tahsin &amp; Tahfidz</span>
                @endif
            </div>
        </button>

    </div>

    <!-- 4. NAVIGATION TABS (TOUCH-FRIENDLY & COLORFUL) -->
    <div class="bg-white/95 backdrop-blur-md p-1.5 sm:p-2 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar lg:flex-wrap scroll-smooth">
            <button
                type="button"
                wire:click="setActiveTab('semua')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'semua' ? 'bg-gradient-to-r from-[#FF8200] to-[#D84315] text-white shadow-md shadow-orange-500/20' : 'text-slate-600 hover:bg-orange-50 hover:text-[#D84315]' }}"
            >
                <span>📑</span> Tampilkan Semua
            </button>

            <button
                type="button"
                wire:click="setActiveTab('presensi')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'presensi' ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-md shadow-emerald-500/20' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-700' }}"
            >
                <span>🕒</span> Presensi &amp; Sholat
            </button>

            <button
                type="button"
                wire:click="setActiveTab('mapel')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'mapel' ? 'bg-gradient-to-r from-sky-600 to-blue-600 text-white shadow-md shadow-sky-500/20' : 'text-slate-600 hover:bg-sky-50 hover:text-sky-700' }}"
            >
                <span>📚</span> Kehadiran Mapel
                @if($countSubj > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'mapel' ? 'bg-white/25 text-white' : 'bg-sky-100 text-sky-700' }}">{{ $countSubj }}</span>
                @endif
            </button>

            <button
                type="button"
                wire:click="setActiveTab('karakter')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'karakter' ? 'bg-gradient-to-r from-purple-600 to-violet-600 text-white shadow-md shadow-purple-500/20' : 'text-slate-600 hover:bg-purple-50 hover:text-purple-700' }}"
            >
                <span>⭐</span> Skor Karakter
            </button>

            <button
                type="button"
                wire:click="setActiveTab('pelanggaran')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'pelanggaran' ? 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-md shadow-rose-500/20' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-700' }}"
            >
                <span>⚠️</span> Pelanggaran
                @if($countViolations > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'pelanggaran' ? 'bg-white/25 text-white' : 'bg-rose-100 text-rose-700' }}">{{ $countViolations }}</span>
                @endif
            </button>

            <button
                type="button"
                wire:click="setActiveTab('nilai')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'nilai' ? 'bg-gradient-to-r from-indigo-600 to-blue-700 text-white shadow-md shadow-indigo-500/20' : 'text-slate-600 hover:bg-indigo-50 hover:text-indigo-700' }}"
            >
                <span>📝</span> Nilai Harian
                @if($gradesToday->isNotEmpty())
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'nilai' ? 'bg-white/25 text-white' : 'bg-indigo-100 text-indigo-700' }}">{{ $gradesToday->count() }}</span>
                @endif
            </button>

            <button
                type="button"
                wire:click="setActiveTab('quran')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'quran' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-md shadow-amber-500/20' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-700' }}"
            >
                <span>📖</span> Capaian Qur'an
            </button>

            <button
                type="button"
                wire:click="setActiveTab('amaliyah')"
                class="px-3.5 sm:px-4 py-2.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'amaliyah' ? 'bg-gradient-to-r from-teal-600 to-emerald-600 text-white shadow-md shadow-teal-500/20' : 'text-slate-600 hover:bg-teal-50 hover:text-teal-700' }}"
            >
                <span>🏡</span> Amaliyah &amp; E-Rapor
            </button>
        </div>
    </div>

    <!-- 5. DETAIL SECTIONS -->
    <div class="space-y-5 sm:space-y-7">

        <!-- SECTION 1 & 2: PRESENSI MASUK & SHOLAT BERJAMAAH -->
        @if($activeTab === 'semua' || $activeTab === 'presensi')
        <section class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-7 shadow-sm border border-slate-200/70 space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                        🕒
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Kehadiran Sekolah &amp; Sholat Berjamaah
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Waktu kedatangan di gerbang sekolah serta ketepatan sholat Dhuhur &amp; Ashar.</p>
                    </div>
                </div>
                <span class="self-start sm:self-center text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-full border border-emerald-200">
                    📅 {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y') }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Waktu Kedatangan -->
                <div class="bg-gradient-to-br from-emerald-50/80 via-white to-emerald-50/30 rounded-2xl p-5 border border-emerald-200/80 flex flex-col justify-between shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider">Presensi Masuk</span>
                            <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-base">🚪</span>
                        </div>
                        <div class="mt-3">
                            @if($arrival)
                                <div class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                    {{ $arrival->waktu_kedatangan ? \Carbon\Carbon::parse($arrival->waktu_kedatangan)->format('H:i') . ' WIB' : ucfirst($arrival->status) }}
                                </div>
                                <div class="mt-2.5 flex items-center gap-2 flex-wrap">
                                    @if($arrival->is_late)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-rose-100 text-rose-800 border border-rose-200">
                                            ⚠️ Terlambat Masuk
                                        </span>
                                    @elseif($arrival->status === 'hadir')
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            ✓ Tepat Waktu (Sebelum 06.45)
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-sky-100 text-sky-800 border border-sky-200">
                                            {{ ucfirst($arrival->status) }}
                                        </span>
                                    @endif
                                </div>
                                @if($arrival->keterangan)
                                    <p class="text-xs text-slate-600 mt-3 bg-white/80 p-2.5 rounded-xl border border-emerald-100">
                                        Catatan: {{ $arrival->keterangan }}
                                    </p>
                                @endif
                            @else
                                <div class="text-xl font-extrabold text-slate-400">Belum Tercatat</div>
                                <p class="text-xs text-slate-500 mt-1">Belum ada scan presensi masuk pada tanggal ini.</p>
                            @endif
                        </div>
                    </div>
                    @if($this->latestArrival && !$arrival)
                        <div class="mt-4 pt-3 border-t border-emerald-200/60 text-[11px] text-slate-600">
                            Terakhir hadir: <strong>{{ \Carbon\Carbon::parse($this->latestArrival->tanggal)->translatedFormat('d M Y') }}</strong>
                            ({{ $this->latestArrival->waktu_kedatangan ? \Carbon\Carbon::parse($this->latestArrival->waktu_kedatangan)->format('H:i') . ' WIB' : ucfirst($this->latestArrival->status) }})
                        </div>
                    @endif
                </div>

                <!-- Sholat Dhuhur -->
                <div class="bg-gradient-to-br from-teal-50/80 via-white to-teal-50/30 rounded-2xl p-5 border border-teal-200/80 flex flex-col justify-between shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-teal-800 uppercase tracking-wider">Sholat Dhuhur</span>
                            <span class="w-8 h-8 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center text-base">🕌</span>
                        </div>
                        <div class="mt-3">
                            @if($dhuhur)
                                <div class="text-xl sm:text-2xl font-black text-slate-900">
                                    @if($dhuhur->status === 'halangan')
                                        🌸 Berhalangan / Haid
                                    @elseif(in_array($dhuhur->status, ['hadir', 'masuk']))
                                        {{ $dhuhur->is_khusyu ? '✓ Tepat Waktu' : '⏳ Masbuk' }}
                                    @else
                                        {{ ucfirst($dhuhur->status) }}
                                    @endif
                                </div>
                                <div class="mt-2.5">
                                    <span class="inline-block px-2.5 py-1 text-xs font-bold rounded-lg {{ $dhuhur->status === 'halangan' ? 'bg-purple-100 text-purple-800 border border-purple-200' : ($dhuhur->is_khusyu ? 'bg-teal-100 text-teal-800 border border-teal-200' : 'bg-amber-100 text-amber-800 border border-amber-200') }}">
                                        {{ $dhuhur->keterangan ?: ($dhuhur->is_khusyu ? 'Hadir Berjamaah Tepat Waktu' : 'Terlambat / Masbuk') }}
                                    </span>
                                </div>
                                @if(!empty($dhuhur->teacher))
                                    <p class="text-[11px] text-slate-500 mt-3">Pendamping: <strong class="text-slate-700">{{ $dhuhur->teacher->name }}</strong></p>
                                @endif
                            @else
                                <div class="text-xl font-extrabold text-slate-400">Belum Tercatat</div>
                                <p class="text-xs text-slate-500 mt-1">Presensi sholat Dhuhur belum tersedia pada tanggal ini.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Sholat Ashar -->
                <div class="bg-gradient-to-br from-cyan-50/80 via-white to-cyan-50/30 rounded-2xl p-5 border border-cyan-200/80 flex flex-col justify-between shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-cyan-800 uppercase tracking-wider">Sholat Ashar</span>
                            <span class="w-8 h-8 rounded-xl bg-cyan-100 text-cyan-700 flex items-center justify-center text-base">🕌</span>
                        </div>
                        <div class="mt-3">
                            @if($ashar)
                                <div class="text-xl sm:text-2xl font-black text-slate-900">
                                    @if($ashar->status === 'halangan')
                                        🌸 Berhalangan / Haid
                                    @elseif(in_array($ashar->status, ['hadir', 'masuk']))
                                        {{ $ashar->is_khusyu ? '✓ Tepat Waktu' : '⏳ Masbuk' }}
                                    @else
                                        {{ ucfirst($ashar->status) }}
                                    @endif
                                </div>
                                <div class="mt-2.5">
                                    <span class="inline-block px-2.5 py-1 text-xs font-bold rounded-lg {{ $ashar->status === 'halangan' ? 'bg-purple-100 text-purple-800 border border-purple-200' : ($ashar->is_khusyu ? 'bg-cyan-100 text-cyan-800 border border-cyan-200' : 'bg-amber-100 text-amber-800 border border-amber-200') }}">
                                        {{ $ashar->keterangan ?: ($ashar->is_khusyu ? 'Hadir Berjamaah Tepat Waktu' : 'Terlambat / Masbuk') }}
                                    </span>
                                </div>
                                @if(!empty($ashar->teacher))
                                    <p class="text-[11px] text-slate-500 mt-3">Pendamping: <strong class="text-slate-700">{{ $ashar->teacher->name }}</strong></p>
                                @endif
                            @else
                                <div class="text-xl font-extrabold text-slate-400">Belum Tercatat</div>
                                <p class="text-xs text-slate-500 mt-1">Presensi sholat Ashar belum tersedia pada tanggal ini.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat 7 Hari Terakhir -->
            @if($this->recentWeeklyAttendances->isNotEmpty())
            <div class="pt-4 border-t border-slate-100">
                <span class="text-xs font-extrabold text-slate-600 uppercase tracking-wider block mb-3">Riwayat Kehadiran 7 Hari Terakhir</span>
                <div class="flex items-center gap-2.5 overflow-x-auto pb-1.5 sm:grid sm:grid-cols-7">
                    @foreach($this->recentWeeklyAttendances as $wAtt)
                        <div class="flex-shrink-0 min-w-[96px] sm:min-w-0 rounded-xl px-3 py-2.5 text-center border {{ $wAtt->is_late ? 'bg-amber-50/70 border-amber-200' : ($wAtt->status === 'hadir' ? 'bg-emerald-50/70 border-emerald-200' : 'bg-sky-50/70 border-sky-200') }}">
                            <div class="text-[10px] text-slate-500 font-bold">{{ \Carbon\Carbon::parse($wAtt->tanggal)->translatedFormat('D, d M') }}</div>
                            <div class="font-black text-sm mt-1 {{ $wAtt->is_late ? 'text-amber-700' : ($wAtt->status === 'hadir' ? 'text-emerald-700' : 'text-sky-700') }}">
                                {{ $wAtt->waktu_kedatangan ? \Carbon\Carbon::parse($wAtt->waktu_kedatangan)->format('H:i') : ucfirst($wAtt->status) }}
                            </div>
                            <div class="text-[10px] font-bold mt-0.5 text-slate-600">
                                {{ $wAtt->is_late ? 'Terlambat' : ($wAtt->status === 'hadir' ? 'Tepat Waktu' : ucfirst($wAtt->status)) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
        </section>
        @endif

        <!-- SECTION 3: KEHADIRAN PER MATA PELAJARAN -->
        @if($activeTab === 'semua' || $activeTab === 'mapel')
        <section class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-7 shadow-sm border border-slate-200/70 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                        📚
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Presensi Kehadiran Per Mata Pelajaran
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Rekap kehadiran per jam pelajaran yang diinputkan langsung oleh guru pengampu.</p>
                    </div>
                </div>
                @if($countSubj > 0)
                    <span class="self-start sm:self-center text-xs font-bold text-sky-700 bg-sky-50 px-3 py-1.5 rounded-full border border-sky-200">
                        {{ $countHadirSubj }} / {{ $countSubj }} Hadir
                    </span>
                @endif
            </div>

            @if($subjAtts->isNotEmpty())
                <!-- Mobile Stacked Cards (md:hidden) -->
                <div class="grid grid-cols-1 gap-3 md:hidden">
                    @foreach($subjAtts as $sa)
                        @php $tj = $sa->teachingJournal; @endphp
                        <div class="p-4 rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50/50 to-white space-y-2.5 shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider text-sky-700 bg-sky-100 px-2 py-0.5 rounded-md mb-1">
                                        Jam ke-{{ $tj?->jam_ke ?? '-' }}
                                    </span>
                                    <h4 class="text-sm font-extrabold text-slate-900 break-words">{{ $tj?->subject?->name ?? 'Mata Pelajaran' }}</h4>
                                    <p class="text-xs text-slate-500 mt-0.5">Guru: <strong class="text-slate-700">{{ $tj?->teacher?->name ?? '-' }}</strong></p>
                                </div>
                                <div class="shrink-0">
                                    @if($sa->status === 'hadir')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">✓ Hadir</span>
                                    @elseif($sa->status === 'izin')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">⏳ Izin</span>
                                    @elseif($sa->status === 'sakit')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-orange-100 text-orange-800">🏥 Sakit</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">❌ {{ ucfirst($sa->status) }}</span>
                                    @endif
                                </div>
                            </div>
                            @if($tj?->materi)
                                <div class="text-xs text-slate-600 bg-white p-2.5 rounded-xl border border-slate-100">
                                    <span class="font-bold text-slate-700">Materi:</span> {{ $tj->materi }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Desktop Table (hidden md:block) -->
                <div class="hidden md:block overflow-hidden rounded-2xl border border-slate-200/80">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="bg-gradient-to-r from-sky-50 to-blue-50/70 text-sky-950 border-b border-sky-100 font-bold text-xs uppercase tracking-wider">
                                <th class="px-4 py-3.5">Jam Ke</th>
                                <th class="px-4 py-3.5">Mata Pelajaran</th>
                                <th class="px-4 py-3.5">Guru Pengajar</th>
                                <th class="px-4 py-3.5 text-center">Status</th>
                                <th class="px-4 py-3.5">Materi Pelajaran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($subjAtts as $sa)
                                @php $tj = $sa->teachingJournal; @endphp
                                <tr class="hover:bg-sky-50/40 transition">
                                    <td class="px-4 py-3.5 font-bold text-slate-700 whitespace-nowrap">
                                        Jam ke-{{ $tj?->jam_ke ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 font-extrabold text-slate-900">
                                        {{ $tj?->subject?->name ?? 'Mata Pelajaran' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600">
                                        {{ $tj?->teacher?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        @if($sa->status === 'hadir')
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">✓ Hadir di Kelas</span>
                                        @elseif($sa->status === 'izin')
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">⏳ Izin</span>
                                        @elseif($sa->status === 'sakit')
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-orange-100 text-orange-800">🏥 Sakit</span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">❌ {{ ucfirst($sa->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 text-xs leading-relaxed">
                                        {{ $tj?->materi ?: '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="bg-slate-50/80 border border-dashed border-slate-200 rounded-2xl p-5 sm:p-6 text-center">
                    <p class="text-sm font-bold text-slate-700">Belum ada inputan jurnal mapel pada tanggal ini.</p>
                    <p class="text-xs text-slate-500 mt-1">KBM mungkin sedang libur atau guru masih dalam proses pengisian jurnal mengajar.</p>

                    @if($this->recentSubjectAttendances->isNotEmpty())
                        <div class="mt-5 pt-4 border-t border-slate-200 text-left">
                            <span class="text-xs font-extrabold text-slate-600 uppercase tracking-wider block mb-3">Riwayat Presensi Mapel Terakhir</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach($this->recentSubjectAttendances as $rsa)
                                    @php $rtj = $rsa->teachingJournal; @endphp
                                    <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 text-xs shadow-2xs">
                                        <div class="flex items-center justify-between text-slate-500 font-semibold mb-1">
                                            <span>{{ $rtj?->tanggal ? \Carbon\Carbon::parse($rtj->tanggal)->translatedFormat('d M Y') : '-' }}</span>
                                            <span class="font-extrabold px-2 py-0.5 rounded {{ $rsa->status === 'hadir' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }} uppercase">{{ $rsa->status }}</span>
                                        </div>
                                        <div class="font-extrabold text-slate-900 text-sm">{{ $rtj?->subject?->name ?? 'Mapel' }}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $rtj?->teacher?->name ?? '-' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </section>
        @endif

        <!-- SECTION 4: SKOR KARAKTER DARI JURNAL MENGAJAR GURU -->
        @if($activeTab === 'semua' || $activeTab === 'karakter')
        <section class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-7 shadow-sm border border-slate-200/70 space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-purple-600 to-violet-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                        ⭐
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Skor Karakter &amp; Catatan Sikap Harian
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Detail skor tambah (apresiasi kebaikan) dan skor kurang (evaluasi sikap) dari guru di jurnal mengajar.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-start sm:self-center bg-purple-50 border border-purple-200 px-3.5 py-2 rounded-xl">
                    <span class="text-xs font-bold text-purple-700">Total Skor:</span>
                    <span class="text-lg font-black text-purple-900">{{ $totalCharacterPoints }} Poin</span>
                </div>
            </div>

            <!-- Score Breakdown Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-gradient-to-br from-purple-50 to-white border border-purple-200/80 rounded-2xl p-4 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Poin di Sekolah</span>
                        <div class="text-xl font-black text-slate-900 mt-0.5">{{ $schoolScoreTotal >= 0 ? "+{$schoolScoreTotal}" : $schoolScoreTotal }}</div>
                    </div>
                    <span class="text-2xl">🏫</span>
                </div>
                <div class="bg-gradient-to-br from-orange-50 to-white border border-orange-200/80 rounded-2xl p-4 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#D84315]">Amaliyah Rumah</span>
                        <div class="text-xl font-black text-slate-900 mt-0.5">+{{ $homeScoreTotal }}</div>
                    </div>
                    <span class="text-2xl">🏡</span>
                </div>
                <div class="bg-gradient-to-br from-emerald-50 to-white border border-emerald-200/80 rounded-2xl p-4 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Capaian Target</span>
                        <div class="text-xl font-black text-slate-900 mt-0.5">{{ $characterPct }}%</div>
                    </div>
                    <span class="text-2xl">🎯</span>
                </div>
            </div>

            @php
                $charToday = $this->characterLogsToday;
                $charRecent = $this->recentCharacterLogs;
            @endphp

            @if($charToday->isNotEmpty())
                <div class="space-y-3">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Catatan Karakter Hari Ini</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach($charToday as $cLog)
                            <div class="p-4 rounded-2xl border {{ $cLog->point_change > 0 ? 'border-emerald-200 bg-gradient-to-br from-emerald-50/80 to-white' : 'border-rose-200 bg-gradient-to-br from-rose-50/80 to-white' }} flex items-start gap-3 shadow-2xs">
                                <span class="w-10 h-10 rounded-xl {{ $cLog->point_change > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }} flex items-center justify-center text-xl shrink-0">
                                    {{ $cLog->point_change > 0 ? '🌟' : '⚠️' }}
                                </span>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <span class="text-xs font-black {{ $cLog->point_change > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                            {{ $cLog->point_change > 0 ? "+{$cLog->point_change} Skor Tambah" : "{$cLog->point_change} Skor Kurang" }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] bg-slate-100 text-slate-600 uppercase font-bold">{{ $cLog->category }}</span>
                                    </div>
                                    <p class="text-sm font-bold text-slate-800 mt-1.5 break-words">{{ $cLog->description }}</p>
                                    <p class="text-[11px] text-slate-500 mt-1.5">Dicatat oleh: <strong class="text-slate-700">{{ $cLog->submitter?->name ?? 'Guru Sekolah' }}</strong></p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="bg-slate-50 border border-dashed border-slate-200 rounded-2xl p-4 text-center text-xs text-slate-500">
                    Tidak ada catatan perubahan poin karakter pada tanggal yang dipilih.
                </div>
            @endif

            @if($charRecent->isNotEmpty())
                <div class="pt-4 border-t border-slate-100">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">Riwayat Catatan Karakter Terakhir</h4>
                    <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto custom-scrollbar pr-1">
                        @foreach($charRecent as $rLog)
                            <div class="py-3 flex items-start sm:items-center justify-between text-xs gap-3">
                                <div class="flex items-start sm:items-center gap-3 min-w-0">
                                    <span class="px-2.5 py-1 rounded-lg font-black text-xs shrink-0 {{ $rLog->point_change > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $rLog->point_change > 0 ? "+{$rLog->point_change}" : $rLog->point_change }}
                                    </span>
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-800 block break-words">{{ $rLog->description }}</span>
                                        <span class="text-[11px] text-slate-500 block mt-0.5">
                                            {{ $rLog->submitter?->name ?? 'Guru' }} • {{ \Carbon\Carbon::parse($rLog->tanggal)->translatedFormat('d M Y') }}
                                        </span>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-500 uppercase shrink-0">{{ $rLog->category }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
        @endif

        <!-- SECTION 5: PELANGGARAN SISWA -->
        @if($activeTab === 'semua' || $activeTab === 'pelanggaran')
        <section class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-7 shadow-sm border border-slate-200/70 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                        ⚠️
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Catatan Pelanggaran &amp; Kedisiplinan
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Bentuk pelanggaran tata tertib sekolah, bobot poin, dan tindak lanjut pembinaan.</p>
                    </div>
                </div>
                <div class="self-start sm:self-center flex items-center gap-2 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-xl">
                    <span class="text-xs font-bold text-emerald-700">Predikat Sikap:</span>
                    <span class="text-xs sm:text-sm font-black text-emerald-900">{{ $sikap['label'] }}</span>
                </div>
            </div>

            @php $allViolations = $this->allViolations; @endphp

            @if($allViolations->isEmpty())
                <div class="bg-gradient-to-br from-emerald-50 to-teal-50/50 border border-emerald-200 rounded-2xl p-6 text-center space-y-2">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl mx-auto">🎉</div>
                    <h4 class="text-base font-extrabold text-emerald-950">Alhamdulillah! Tidak Ada Catatan Pelanggaran</h4>
                    <p class="text-xs text-emerald-800 max-w-md mx-auto leading-relaxed">
                        Ananda memiliki kedisiplinan yang sangat baik dan senantiasa menaati tata tertib sekolah. Terus dampingi dan berikan apresiasi kepada ananda!
                    </p>
                </div>
            @else
                <!-- Mobile Stacked Cards (md:hidden) -->
                <div class="grid grid-cols-1 gap-3 md:hidden">
                    @foreach($allViolations as $v)
                        <div class="p-4 rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50/60 to-white space-y-2.5 shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="text-[11px] font-bold text-slate-500 block">
                                        {{ \Carbon\Carbon::parse($v->tanggal)->translatedFormat('d M Y') }} {{ $v->jam ? "• {$v->jam}" : '' }}
                                    </span>
                                    <h4 class="text-sm font-extrabold text-rose-950 mt-0.5 break-words">{{ $v->bentuk_pelanggaran }}</h4>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-black bg-rose-100 text-rose-800 shrink-0">
                                    -{{ $v->poin }} Poin
                                </span>
                            </div>
                            <div class="text-xs text-slate-600 space-y-1 bg-white p-3 rounded-xl border border-rose-100">
                                <div><strong class="text-slate-800">Pelapor:</strong> {{ $v->teacher?->name ?? 'Guru Piket' }}</div>
                                <div><strong class="text-slate-800">Tindak Lanjut:</strong> {{ $v->tindak_lanjut_langsung ?: '-' }}</div>
                                <div><strong class="text-slate-800">Penanganan:</strong> {{ $v->penanganan_wali_kelas ?: ($v->penanganan_bk ?: '-') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Desktop Table (hidden md:block) -->
                <div class="hidden md:block overflow-hidden rounded-2xl border border-slate-200/80">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="bg-gradient-to-r from-rose-50 to-red-50/70 text-rose-950 border-b border-rose-100 font-bold text-xs uppercase tracking-wider">
                                <th class="px-4 py-3.5">Tanggal &amp; Jam</th>
                                <th class="px-4 py-3.5">Bentuk Pelanggaran</th>
                                <th class="px-4 py-3.5 text-center">Poin</th>
                                <th class="px-4 py-3.5">Pelapor</th>
                                <th class="px-4 py-3.5">Tindak Lanjut</th>
                                <th class="px-4 py-3.5">Penanganan Wali / BK</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($allViolations as $v)
                                <tr class="hover:bg-rose-50/40 transition">
                                    <td class="px-4 py-3.5 font-semibold text-slate-700 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($v->tanggal)->translatedFormat('d M Y') }}
                                        <span class="block text-[11px] text-slate-400">{{ $v->jam ?: '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 font-extrabold text-rose-950">{{ $v->bentuk_pelanggaran }}</td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-black bg-rose-100 text-rose-800">-{{ $v->poin }} Poin</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600">{{ $v->teacher?->name ?? 'Guru Piket' }}</td>
                                    <td class="px-4 py-3.5 text-slate-700 text-xs">{{ $v->tindak_lanjut_langsung ?: '-' }}</td>
                                    <td class="px-4 py-3.5 text-slate-700 text-xs">{{ $v->penanganan_wali_kelas ?: ($v->penanganan_bk ?: '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        @endif

        <!-- SECTION 6: NILAI SISWA PER HARI (PENILAIAN HARIAN MAPEL) - Disembunyikan sementara -->
        @if(false && ($activeTab === 'semua' || $activeTab === 'nilai'))
        <section class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-7 shadow-sm border border-slate-200/70 space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-blue-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                        📝
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Nilai Penilaian Harian (PH / UH / Tugas)
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Hasil asesmen harian per mata pelajaran beserta catatan evaluasi dari guru pengajar.</p>
                    </div>
                </div>
                @if($avgGradeToday !== null)
                    <span class="self-start sm:self-center text-xs font-bold text-indigo-700 bg-indigo-50 px-3 py-1.5 rounded-full border border-indigo-200">
                        Rata-rata Hari Ini: {{ $avgGradeToday }}
                    </span>
                @endif
            </div>

            @if($gradesToday->isNotEmpty())
                <div class="space-y-3">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Nilai Penilaian Tanggal Dipilih</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($gradesToday as $g)
                            <div class="bg-gradient-to-br from-indigo-50/80 via-white to-purple-50/50 rounded-2xl p-4 sm:p-5 border border-indigo-200/80 shadow-2xs flex flex-col justify-between">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-100 text-indigo-800 uppercase">
                                                {{ $g->custom_type_name ?: ucfirst($g->type ?: 'Penilaian Harian') }}
                                            </span>
                                            <div class="font-extrabold text-sm sm:text-base text-slate-900 mt-1.5 break-words">{{ $g->subject?->name ?? 'Mata Pelajaran' }}</div>
                                        </div>
                                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-600 to-purple-600 text-white flex items-center justify-center text-lg font-black shadow-sm shrink-0">
                                            {{ $g->nilai_akhir }}
                                        </div>
                                    </div>
                                    @if($g->materi)
                                        <p class="text-xs text-slate-500 mt-2">Materi: {{ $g->materi }}</p>
                                    @endif
                                    @if($g->catatan_guru)
                                        <p class="text-xs text-slate-700 mt-2.5 bg-white/90 p-2.5 rounded-xl border border-indigo-100">
                                            <strong class="text-indigo-900">Catatan Guru:</strong> "{{ $g->catatan_guru }}"
                                        </p>
                                    @endif
                                </div>
                                <div class="mt-3 pt-2.5 border-t border-indigo-100 flex items-center justify-between text-[11px]">
                                    <span class="text-slate-500">Guru: <strong class="text-slate-700">{{ $g->teacher?->name ?? '-' }}</strong></span>
                                    <span class="font-bold {{ $g->nilai_akhir >= 70 ? 'text-emerald-700' : 'text-amber-700' }}">{{ $g->predikat }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($recentGrades->isNotEmpty())
                <div class="{{ $gradesToday->isNotEmpty() ? 'pt-4 border-t border-slate-100' : '' }}">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">Daftar Penilaian Harian Terbaru</h4>

                    <!-- Mobile Stacked Cards (md:hidden) -->
                    <div class="grid grid-cols-1 gap-3 md:hidden">
                        @foreach($recentGrades as $rg)
                            <div class="p-4 rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50/40 to-white space-y-2 shadow-2xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="text-[11px] font-bold text-slate-500 block">
                                            {{ $rg->tanggal ? \Carbon\Carbon::parse($rg->tanggal)->translatedFormat('d M Y') : '-' }} • {{ $rg->custom_type_name ?: strtoupper($rg->type ?: 'PH') }}
                                        </span>
                                        <h5 class="text-sm font-extrabold text-slate-900 mt-0.5 break-words">{{ $rg->subject?->name ?? '-' }}</h5>
                                        <p class="text-[11px] text-slate-500">Guru: {{ $rg->teacher?->name ?? '-' }}</p>
                                    </div>
                                    <span class="px-3 py-1 rounded-xl font-black text-sm shrink-0 {{ $rg->nilai_akhir >= 75 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $rg->nilai_akhir }}
                                    </span>
                                </div>
                                @if($rg->catatan_guru)
                                    <div class="text-xs text-slate-600 bg-white p-2.5 rounded-xl border border-slate-100">
                                        "{{ $rg->catatan_guru }}"
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Desktop Table (hidden md:block) -->
                    <div class="hidden md:block overflow-hidden rounded-2xl border border-slate-200/80">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="bg-gradient-to-r from-indigo-50 to-blue-50/70 text-indigo-950 border-b border-indigo-100 font-bold text-xs uppercase tracking-wider">
                                    <th class="px-4 py-3.5">Tanggal</th>
                                    <th class="px-4 py-3.5">Mata Pelajaran</th>
                                    <th class="px-4 py-3.5">Jenis Penilaian</th>
                                    <th class="px-4 py-3.5 text-center">Nilai</th>
                                    <th class="px-4 py-3.5">Guru</th>
                                    <th class="px-4 py-3.5">Catatan Guru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($recentGrades as $rg)
                                    <tr class="hover:bg-indigo-50/30 transition">
                                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                            {{ $rg->tanggal ? \Carbon\Carbon::parse($rg->tanggal)->translatedFormat('d M Y') : '-' }}
                                        </td>
                                        <td class="px-4 py-3 font-extrabold text-slate-900">
                                            {{ $rg->subject?->name ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 uppercase text-xs font-bold">
                                            {{ $rg->custom_type_name ?: ($rg->type ?: 'PH') }}
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <span class="inline-block px-3 py-1 rounded-full font-black text-xs {{ $rg->nilai_akhir >= 75 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $rg->nilai_akhir }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ $rg->teacher?->name ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-700 text-xs">
                                            {{ $rg->catatan_guru ?: '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="bg-slate-50 border border-dashed border-slate-200 rounded-2xl p-6 text-center text-xs text-slate-500">
                    Belum ada rekaman nilai harian untuk ananda pada sistem.
                </div>
            @endif
        </section>
        @endif

        <!-- SECTION 7: CAPAIAN PENILAIAN AL-QUR'AN -->
        @if($activeTab === 'semua' || $activeTab === 'quran')
        <section class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-7 shadow-sm border border-slate-200/70 space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#FF8200] to-amber-500 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                        📖
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Capaian Pembelajaran Al-Qur'an (Tahsin &amp; Tahfidz)
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Pantauan setoran hafalan baru (Ziyadah), muraja'ah, dan mutu bacaan tajwid/makhraj.</p>
                    </div>
                </div>
            </div>

            @php $qRecentList = $this->recentQuranAchievements; @endphp
            <a class="inline-flex font-bold text-orange-700 underline" href="{{ route('report.quran-progress', ['student' => $activeStudent->id]) }}">Unduh riwayat Al-Qur’an (PDF)</a>

            @if($quranTodayList->isNotEmpty())
                <div class="space-y-3">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Setoran Al-Qur'an Tanggal Dipilih</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($quranTodayList as $qa)
                            <div class="bg-gradient-to-br from-orange-50/80 via-amber-50/40 to-white rounded-2xl p-5 border border-orange-200/90 space-y-3 shadow-2xs">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="px-2.5 py-1 text-xs font-extrabold rounded-lg bg-orange-100 text-[#D84315] uppercase">
                                        {{ $qa->program_label }}
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        @if($qa->scale_score !== null)
                                            <span class="px-2.5 py-1 text-xs font-black rounded-lg bg-white text-slate-800 border border-orange-200">
                                                Skor: {{ $qa->scale_score }}
                                            </span>
                                        @endif
                                        <span class="px-2.5 py-1 text-xs font-extrabold rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            {{ $qa->predikat ?: 'Mumtaz' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                                    <div class="bg-white/90 p-3 rounded-xl border border-orange-100">
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 block">Ziyadah / Jilid</span>
                                        <span class="text-sm font-extrabold text-slate-900 mt-0.5 block">{{ $qa->ziyadah_formatted }}</span>
                                    </div>
                                    <div class="bg-white/90 p-3 rounded-xl border border-orange-100">
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-700 block">Muraja'ah</span>
                                        <span class="text-sm font-bold text-slate-800 mt-0.5 block">{{ $qa->murajaah_formatted }}</span>
                                    </div>
                                </div>

                                @if($qa->catatan)
                                    <div class="bg-white/90 p-3 rounded-xl border border-amber-100 text-xs text-slate-700">
                                        <span class="font-extrabold block text-[#D84315] mb-0.5">Catatan Guru / Tajwid:</span>
                                        {{ $qa->catatan }}
                                    </div>
                                @endif
                                <div class="text-[11px] text-slate-500">
                                    Pengampu: <strong class="text-slate-700">{{ $qa->teacher?->name ?? 'Guru Al-Qur\'an' }}</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($qRecentList->isNotEmpty())
                <div class="{{ $quranTodayList->isNotEmpty() ? 'pt-4 border-t border-slate-100' : '' }}">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">Riwayat Setoran Al-Qur'an Terakhir</h4>
                    <div class="space-y-3">
                        @foreach($qRecentList as $rqa)
                            <div class="bg-slate-50/80 hover:bg-orange-50/30 rounded-2xl p-4 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs transition">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-extrabold text-slate-900 text-sm">{{ $rqa->ziyadah_formatted }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-orange-100 text-[#D84315] font-bold text-[10px] uppercase">{{ $rqa->program_label }}</span>
                                    </div>
                                    <div class="text-slate-600">
                                        Muraja'ah: <strong class="text-slate-800">{{ $rqa->murajaah_formatted }}</strong>
                                        • Guru: {{ $rqa->teacher?->name ?? 'Guru Al-Qur\'an' }}
                                    </div>
                                    @if($rqa->catatan)
                                        <p class="text-slate-600 italic">"{{ $rqa->catatan }}"</p>
                                    @endif
                                </div>
                                <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-200/70">
                                    <span class="font-black text-emerald-700 bg-emerald-50 px-3 py-1 rounded-lg border border-emerald-200">
                                        {{ $rqa->predikat ?: 'Mumtaz' }}{{ $rqa->scale_score ? " ({$rqa->scale_score})" : '' }}
                                    </span>
                                    <span class="text-[11px] font-medium text-slate-400">
                                        {{ \Carbon\Carbon::parse($rqa->tanggal)->translatedFormat('d M Y') }}
                                    </span>
                                    <a class="font-bold text-orange-700 underline" href="{{ route('report.quran-progress', [$activeStudent->id, $rqa->id]) }}">Unduh penilaian (PDF)</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="bg-slate-50 border border-dashed border-slate-200 rounded-2xl p-6 text-center text-xs text-slate-500">
                    Belum ada catatan setoran Al-Qur'an tersimpan untuk ananda.
                </div>
            @endif
        </section>
        @endif

        <!-- SECTION 8: CHECKLIST AMALIYAH RUMAH & E-RAPOR -->
        @if($activeTab === 'semua' || $activeTab === 'amaliyah')
        <section class="space-y-5 sm:space-y-6">
            <!-- E-Rapor Banner -->
            <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-sm border border-slate-200/70">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                        📑
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">E-Rapor Akademik Ananda</h3>
                        <p class="text-xs text-slate-500">Dokumen resmi laporan hasil belajar semester ananda.</p>
                    </div>
                </div>

                @if($activeStudent->is_administrasi_lunas)
                    <div class="bg-gradient-to-r from-emerald-50 to-teal-50/70 border border-emerald-200 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h4 class="text-sm font-extrabold text-emerald-950">✓ Administrasi Sekolah Lunas</h4>
                            <p class="text-xs text-emerald-800 mt-0.5">Anda dapat mengunduh dokumen E-Rapor hasil belajar ananda kapan saja.</p>
                        </div>
                        <a
                            href="/portal/rapor/{{ $activeStudent->id }}"
                            target="_blank"
                            class="inline-flex items-center justify-center px-4 py-2.5 text-xs sm:text-sm font-bold rounded-xl text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition active:scale-95 shrink-0"
                        >
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            Unduh E-Rapor PDF
                        </a>
                    </div>
                @else
                    <div class="bg-gradient-to-r from-amber-50 to-orange-50/70 border border-amber-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg shrink-0">ℹ️</div>
                        <div>
                            <h4 class="text-sm font-extrabold text-amber-950">Akses E-Rapor Memerlukan Penyelesaian Administrasi</h4>
                            <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">Silakan menyelesaikan administrasi sekolah ananda atau menghubungi bagian Tata Usaha / Keuangan sekolah untuk mengaktifkan akses unduh E-Rapor.</p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Checklists Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
                <!-- Kegiatan Pagi -->
                <div class="bg-white shadow-sm rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-slate-200/70 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#FF8200] to-amber-500 text-white flex items-center justify-center text-base shadow-xs">☀️</span>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Checklist Amaliyah Pagi</h3>
                                <p class="text-[11px] text-slate-500">Pembiasaan baik di rumah sebelum berangkat sekolah</p>
                            </div>
                        </div>

                        @if (session()->has('message_morning'))
                            <div class="px-3.5 py-2.5 mb-4 text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-2">
                                <span>✓</span> {{ session('message_morning') }}
                            </div>
                        @endif

                        <div class="space-y-2.5">
                            <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 hover:border-orange-300 bg-slate-50/60 hover:bg-orange-50/40 cursor-pointer transition min-h-[48px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Sholat Subuh Tepat Waktu</span>
                                <input type="checkbox" wire:model="morning_sholat_subuh" class="w-5 h-5 rounded-md border-slate-300 text-[#FF8200] focus:ring-[#FF8200]">
                            </label>
                            <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 hover:border-orange-300 bg-slate-50/60 hover:bg-orange-50/40 cursor-pointer transition min-h-[48px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Merapikan Tempat Tidur Mandiri</span>
                                <input type="checkbox" wire:model="morning_merapikan_tempat_tidur" class="w-5 h-5 rounded-md border-slate-300 text-[#FF8200] focus:ring-[#FF8200]">
                            </label>
                            <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 hover:border-orange-300 bg-slate-50/60 hover:bg-orange-50/40 cursor-pointer transition min-h-[48px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Meminta Doa Restu Orang Tua</span>
                                <input type="checkbox" wire:model="morning_meminta_doa" class="w-5 h-5 rounded-md border-slate-300 text-[#FF8200] focus:ring-[#FF8200]">
                            </label>
                        </div>
                    </div>

                    <div class="pt-4 mt-2">
                        <button
                            type="button"
                            wire:click="saveMorning"
                            class="w-full bg-gradient-to-r from-[#FF8200] to-[#D84315] hover:from-[#e67500] hover:to-[#bf360c] text-white py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow-md shadow-orange-500/20 transition active:scale-98 cursor-pointer"
                        >
                            Simpan Amaliyah Pagi (+Poin Karakter)
                        </button>
                    </div>
                </div>

                <!-- Kegiatan Sore/Malam -->
                <div class="bg-white shadow-sm rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-slate-200/70 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-600 to-purple-600 text-white flex items-center justify-center text-base shadow-xs">🌙</span>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Checklist Amaliyah Sore &amp; Malam</h3>
                                <p class="text-[11px] text-slate-500">Pembiasaan ibadah &amp; belajar mandiri di rumah</p>
                            </div>
                        </div>

                        @if (session()->has('message_evening'))
                            <div class="px-3.5 py-2.5 mb-4 text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-2">
                                <span>✓</span> {{ session('message_evening') }}
                            </div>
                        @endif

                        <div class="space-y-2.5">
                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-indigo-300 bg-slate-50/60 hover:bg-indigo-50/40 cursor-pointer transition min-h-[46px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Sholat Maghrib</span>
                                <input type="checkbox" wire:model="evening_sholat_maghrib" class="w-5 h-5 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </label>
                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-indigo-300 bg-slate-50/60 hover:bg-indigo-50/40 cursor-pointer transition min-h-[46px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Sholat Isya'</span>
                                <input type="checkbox" wire:model="evening_sholat_isya" class="w-5 h-5 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </label>
                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-indigo-300 bg-slate-50/60 hover:bg-indigo-50/40 cursor-pointer transition min-h-[46px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Muraja'ah Hafalan Al-Qur'an</span>
                                <input type="checkbox" wire:model="evening_murajaah" class="w-5 h-5 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </label>
                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-indigo-300 bg-slate-50/60 hover:bg-indigo-50/40 cursor-pointer transition min-h-[46px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Mengaji / Membaca Al-Qur'an</span>
                                <input type="checkbox" wire:model="evening_mengaji" class="w-5 h-5 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </label>
                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-indigo-300 bg-slate-50/60 hover:bg-indigo-50/40 cursor-pointer transition min-h-[46px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Membantu Orang Tua di Rumah</span>
                                <input type="checkbox" wire:model="evening_membantu_ortu" class="w-5 h-5 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </label>
                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-indigo-300 bg-slate-50/60 hover:bg-indigo-50/40 cursor-pointer transition min-h-[46px]">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">Persiapan Peralatan Sekolah Esok Hari</span>
                                <input type="checkbox" wire:model="evening_persiapan_sekolah" class="w-5 h-5 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </label>
                        </div>
                    </div>

                    <div class="pt-4 mt-2">
                        <button
                            type="button"
                            wire:click="saveEvening"
                            class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow-md shadow-indigo-500/20 transition active:scale-98 cursor-pointer"
                        >
                            Simpan Amaliyah Malam (+Poin Karakter)
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- =========================================================== -->
        <!-- FORMULIR BK 1: DCM (Daftar Cek Masalah) - Diisi Siswa via Akun Orang Tua -->
        <!-- =========================================================== -->
        <section class="bg-white rounded-2xl overflow-hidden border border-slate-200/80 shadow-sm">
            <div class="p-4 sm:p-6 bg-gradient-to-r from-violet-700 to-indigo-600 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold tracking-tight">Formulir DCM — Daftar Cek Masalah (BK)</h3>
                        <p class="text-xs text-violet-100 mt-0.5">Diisi oleh ananda ({{ $activeStudent->name }}) melalui akun orang tua · Bersifat Pribadi &amp; Rahasia</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="$toggle('showDcmForm')"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-violet-700 hover:bg-violet-50 shadow-sm transition shrink-0 cursor-pointer"
                >
                    {{ $showDcmForm ? 'Tutup Formulir DCM' : ($dcmResponse ? 'Lihat / Edit DCM' : 'Isi Formulir DCM') }}
                </button>
            </div>

            @if(session('dcm_success'))
                <div class="mx-4 sm:mx-6 mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm font-semibold text-emerald-800">
                    ✅ {{ session('dcm_success') }}
                </div>
            @endif

            @if($dcmResponse && !$showDcmForm)
                <div class="p-4 sm:p-6 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
                    <div class="text-xs sm:text-sm text-slate-600">
                        <span class="font-bold text-slate-800">Status:</span> Sudah diisi pada {{ optional($dcmResponse->submitted_at)->translatedFormat('d M Y, H:i') ?? '-' }}
                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-100 text-violet-800">
                            Total "Iya": {{ $dcmResponse->total_score }} item
                        </span>
                    </div>
                </div>
            @endif

            @if($showDcmForm)
                <div class="p-4 sm:p-6 space-y-6">
                    @foreach($dcmCategories as $field => $cat)
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div class="px-4 py-3 bg-slate-100/80 border-b border-slate-200 flex items-center justify-between">
                                <h4 class="text-xs sm:text-sm font-extrabold text-slate-800">{{ $cat['label'] }}</h4>
                                <span class="text-[11px] font-bold text-violet-700">{{ count($cat['questions']) }} Pertanyaan</span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @foreach($cat['questions'] as $no => $qText)
                                    @php $ans = $dcmState[$field][$no] ?? null; @endphp
                                    <div class="px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/60">
                                        <span class="text-xs sm:text-sm text-slate-700">{{ $no }}. {{ $qText }}</span>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <button type="button" wire:click="setDcmAnswer('{{ $field }}', {{ $no }}, 'ya')"
                                                class="px-3 py-1 rounded-lg text-xs font-bold border transition cursor-pointer {{ $ans === 'ya' ? 'bg-violet-600 text-white border-violet-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                                                Iya
                                            </button>
                                            <button type="button" wire:click="setDcmAnswer('{{ $field }}', {{ $no }}, 'tidak')"
                                                class="px-3 py-1 rounded-lg text-xs font-bold border transition cursor-pointer {{ $ans === 'tidak' ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                                                Tidak
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Uraian Masalah 1 (Opsional)</label>
                            <textarea wire:model="dcmUraian1" rows="2" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Uraian Masalah 2 (Opsional)</label>
                            <textarea wire:model="dcmUraian2" rows="2" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Uraian Masalah 3 (Opsional)</label>
                            <textarea wire:model="dcmUraian3" rows="2" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="button" wire:click="submitDcm" class="px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                            Simpan Formulir DCM
                        </button>
                    </div>
                </div>
            @endif
        </section>

        <!-- =========================================================== -->
        <!-- FORMULIR BK 2: ASPEK KONSELING SISWA (C. ASPEK KONSELI) -->
        <!-- =========================================================== -->
        <section class="bg-white rounded-2xl overflow-hidden border border-orange-200/80 shadow-sm">
            <div class="p-4 sm:p-6 bg-gradient-to-r from-[#E45527] to-[#F58222] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold tracking-tight">Formulir Aspek Konseling Siswa (BK)</h3>
                        <p class="text-xs text-orange-50 mt-0.5">Diisi oleh ananda ({{ $activeStudent->name }}) melalui akun orang tua · Pilihan jawaban: Iya / Tidak</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="$toggle('showAspekForm')"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-[#C2410C] hover:bg-orange-50 shadow-sm transition shrink-0 cursor-pointer"
                >
                    {{ $showAspekForm ? 'Tutup Aspek Konseling' : ($aspekResponse ? 'Lihat / Edit Aspek Konseling' : 'Isi Aspek Konseling') }}
                </button>
            </div>

            @if(session('aspek_success'))
                <div class="mx-4 sm:mx-6 mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm font-semibold text-emerald-800">
                    ✅ {{ session('aspek_success') }}
                </div>
            @endif

            @if($aspekResponse && !$showAspekForm)
                <div class="p-4 sm:p-6 flex flex-wrap items-center justify-between gap-3 bg-orange-50/40">
                    <div class="text-xs sm:text-sm text-slate-600">
                        <span class="font-bold text-slate-800">Status:</span> Sudah diisi pada {{ optional($aspekResponse->submitted_at)->translatedFormat('d M Y, H:i') ?? '-' }}
                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800">
                            Total "Iya": {{ $aspekResponse->total_score }} item
                        </span>
                    </div>
                </div>
            @endif

            @if($showAspekForm)
                <div class="p-4 sm:p-6 space-y-6">
                    @foreach($aspekCategories as $field => $cat)
                        <div class="border border-orange-200/80 rounded-xl overflow-hidden">
                            <div class="px-4 py-3 bg-orange-50/80 border-b border-orange-200/80 flex items-center justify-between">
                                <h4 class="text-xs sm:text-sm font-extrabold text-slate-800">{{ $cat['label'] }}</h4>
                                <span class="text-[11px] font-bold text-[#C2410C]">{{ count($cat['questions']) }} Item</span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @foreach($cat['questions'] as $no => $qText)
                                    @php $ans = $aspekState[$field][$no] ?? null; @endphp
                                    <div class="px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-orange-50/30">
                                        <span class="text-xs sm:text-sm text-slate-700">{{ $no }}. {{ $qText }}</span>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <button type="button" wire:click="setAspekAnswer('{{ $field }}', {{ $no }}, 'ya')"
                                                class="px-3.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer {{ $ans === 'ya' ? 'bg-[#E45527] text-white border-[#E45527]' : 'bg-white text-slate-600 border-slate-300 hover:bg-orange-50' }}">
                                                Iya
                                            </button>
                                            <button type="button" wire:click="setAspekAnswer('{{ $field }}', {{ $no }}, 'tidak')"
                                                class="px-3.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer {{ $ans === 'tidak' ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                                                Tidak
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="flex justify-end">
                        <button type="button" wire:click="submitAspekKonseli" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#E45527] to-[#F58222] hover:from-[#C2410C] hover:to-[#E45527] text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                            Simpan Aspek Konseling
                        </button>
                    </div>
                </div>
            @endif
        </section>
        @endif

    </div>
    @endif

</div>

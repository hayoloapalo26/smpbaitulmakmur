<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter & Pencarian --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-gray-900 rounded-2xl shadow-xs border border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="flex-1">
                <label for="searchStudent" class="sr-only">Cari Santri</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <x-heroicon-m-magnifying-glass class="w-4 h-4" />
                    </div>
                    <input
                        id="searchStudent"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama santri atau NIS..."
                        class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    />
                </div>
            </div>

            <div class="sm:w-64">
                <label for="filterClassroom" class="sr-only">Filter Kelas</label>
                <select
                    id="filterClassroom"
                    wire:model.live="selectedClassId"
                    class="w-full px-3 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @foreach($rankings as $className => $students)
            @php
                $headingClass = str_starts_with(strtolower(trim($className)), 'kelas') ? $className : "Kelas {$className}";
            @endphp
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3 bg-gradient-to-r from-emerald-50/70 via-white to-amber-50/40 dark:from-emerald-950/30 dark:via-gray-900 dark:to-amber-950/20">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-base">🏆</span>
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold text-gray-900 dark:text-white">{{ $headingClass }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Peringkat berdasarkan jumlah setoran Ziyadah dan rata-rata skor kualitas bacaan</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 shrink-0">
                        {{ $students->count() }} Santri
                    </span>
                </div>

                {{-- Tampilan Mobile Cards --}}
                <div class="p-4 space-y-3 md:hidden">
                    @forelse($students as $index => $student)
                        @php
                            $rank = $index + 1;
                            $rankBadge = match($rank) {
                                1 => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/50 dark:text-amber-300 dark:border-amber-700',
                                2 => 'bg-slate-200 text-slate-800 border-slate-300 dark:bg-slate-700 dark:text-slate-200 dark:border-slate-600',
                                3 => 'bg-orange-100 text-orange-800 border-orange-300 dark:bg-orange-900/50 dark:text-orange-300 dark:border-orange-700',
                                default => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
                            };
                        @endphp
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-black border shrink-0 {{ $rankBadge }}">
                                        #{{ $rank }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm text-gray-900 dark:text-white truncate">{{ $student->name }}</div>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400">NIS: {{ $student->nis ?: '-' }}</div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-extrabold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                                        {{ $student->ziyadah_count }}x Setoran
                                    </span>
                                </div>
                            </div>

                            <div class="bg-white dark:bg-gray-900 rounded-lg p-3 border border-gray-200/80 dark:border-gray-700 space-y-1.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Capaian Ziyadah Terakhir (Surat &amp; Ayat)</div>
                                @if($student->latest_ziyadah_text)
                                    <div class="text-xs font-extrabold text-emerald-700 dark:text-emerald-300">
                                        📖 {{ $student->latest_ziyadah_text }}
                                    </div>
                                    @if(!empty($student->recent_ziyadah_details) && count($student->recent_ziyadah_details) > 1)
                                        <div class="flex flex-wrap gap-1 pt-1">
                                            @foreach($student->recent_ziyadah_details as $det)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                                    {{ $det['label'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <div class="text-xs italic text-gray-400">Belum ada setoran Ziyadah</div>
                                @endif
                            </div>

                            <div class="flex items-center justify-between text-xs pt-1">
                                <span class="text-gray-500 dark:text-gray-400">Rata-rata Skor:</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-black text-gray-900 dark:text-white">{{ $student->avg_score !== null ? $student->avg_score : '-' }}</span>
                                    @if($student->latest_predikat)
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                                            {{ $student->latest_predikat }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada data siswa.</div>
                    @endforelse
                </div>

                {{-- Tampilan Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                        <thead class="text-xs font-bold text-gray-700 uppercase bg-gray-50 dark:bg-gray-800/80 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="px-4 py-3.5 w-24 text-center">Peringkat</th>
                                <th class="px-4 py-3.5 w-28">NIS</th>
                                <th class="px-4 py-3.5">Nama Siswa</th>
                                <th class="px-4 py-3.5">Capaian Ziyadah (Surat &amp; Ayat)</th>
                                <th class="px-4 py-3.5 text-center w-36">Jumlah Setoran</th>
                                <th class="px-4 py-3.5 text-center w-40">Skor &amp; Predikat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($students as $index => $student)
                                @php
                                    $rank = $index + 1;
                                    $rankMedal = match($rank) {
                                        1 => '🥇 1',
                                        2 => '🥈 2',
                                        3 => '🥉 3',
                                        default => (string) $rank,
                                    };
                                    $rankClass = match($rank) {
                                        1 => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/50 dark:text-amber-300 dark:border-amber-700 font-black',
                                        2 => 'bg-slate-200 text-slate-800 border-slate-300 dark:bg-slate-700 dark:text-slate-200 dark:border-slate-600 font-black',
                                        3 => 'bg-orange-100 text-orange-800 border-orange-300 dark:bg-orange-900/50 dark:text-orange-300 dark:border-orange-700 font-black',
                                        default => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 font-bold',
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs border {{ $rankClass }}">
                                            {{ $rankMedal }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        {{ $student->nis ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-white">
                                        <div>{{ $student->name }}</div>
                                        @if($student->kelas_quran)
                                            <span class="inline-block mt-0.5 text-[10px] font-semibold px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 uppercase">
                                                {{ str_replace('_', ' ', $student->kelas_quran) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if($student->latest_ziyadah_text)
                                            <div class="font-bold text-emerald-700 dark:text-emerald-300 text-sm flex items-center gap-1.5 flex-wrap">
                                                <span>📖 {{ $student->latest_ziyadah_text }}</span>
                                                @if(!empty($student->recent_ziyadah_details[0]['tanggal']))
                                                    <span class="text-[11px] font-medium text-gray-400">({{ $student->recent_ziyadah_details[0]['tanggal'] }})</span>
                                                @endif
                                            </div>
                                            @if(!empty($student->recent_ziyadah_details) && count($student->recent_ziyadah_details) > 1)
                                                <div class="flex flex-wrap items-center gap-1 mt-1.5">
                                                    @foreach($student->recent_ziyadah_details as $det)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                                            <span>{{ $det['label'] }}</span>
                                                            @if($det['tanggal'])
                                                                <span class="text-[10px] text-gray-400">({{ $det['tanggal'] }})</span>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs italic text-gray-400">Belum ada setoran Ziyadah</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold {{ $student->ziyadah_count > 0 ? 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-500' }}">
                                            {{ $student->ziyadah_count }}x Setoran
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        @if($student->avg_score !== null)
                                            <div class="font-black text-base text-gray-900 dark:text-white">
                                                {{ $student->avg_score }}
                                            </div>
                                            @if($student->latest_predikat)
                                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                                                    {{ $student->latest_predikat }}
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Belum ada data siswa.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>

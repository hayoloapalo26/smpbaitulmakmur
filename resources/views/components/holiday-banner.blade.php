@php
    $holidays = collect();
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('school_holidays') && auth()->check()) {
            $holidays = \App\Models\SchoolHoliday::getActiveHolidays(auth()->user()->institution_id ?: null);
        }
    } catch (\Throwable) {
        $holidays = collect();
    }
@endphp

@if($holidays->isNotEmpty())
    <div class="mb-4 space-y-2">
        @foreach($holidays as $holiday)
            <div class="rounded-xl border border-orange-300 dark:border-orange-700 bg-gradient-to-r from-orange-50 via-amber-50 to-orange-100/80 dark:from-orange-950/50 dark:to-amber-950/40 px-4 py-3 shadow-sm flex items-start gap-3">
                <span class="text-xl leading-none shrink-0 mt-0.5">🏖️</span>
                <div class="text-xs sm:text-sm text-orange-950 dark:text-orange-100">
                    <strong class="font-extrabold text-[#C2410C] dark:text-orange-300">Pemberitahuan Libur Sekolah ({{ $holiday->title }}):</strong>
                    <span>
                        Sekolah libur dari tanggal
                        <strong>{{ \Carbon\Carbon::parse($holiday->start_date)->translatedFormat('d M Y') }}</strong>
                        sampai tanggal
                        <strong>{{ \Carbon\Carbon::parse($holiday->end_date)->translatedFormat('d M Y') }}</strong>.
                    </span>
                    @if(!empty($holiday->description))
                        <span class="block text-xs text-orange-800 dark:text-orange-200/80 mt-0.5">{{ $holiday->description }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

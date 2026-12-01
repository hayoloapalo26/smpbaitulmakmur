<?php

namespace App\Filament\Staff\Pages;

use App\Filament\Staff\Resources\QuranAchievementResource;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\QuranAchievement;
use App\Models\Student;
use App\Models\User;
use Filament\Pages\Page;

class TahfidzRanking extends Page
{
    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasAnyRole(array_merge(User::QURAN_TEACHER_ROLES, ['koordinator_madin', 'waka_kurikulum', 'kepala_sekolah', 'superadmin'])) ?? false;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(array_merge(User::QURAN_TEACHER_ROLES, ['koordinator_madin', 'waka_kurikulum', 'kepala_sekolah', 'superadmin'])) ?? false;
    }

    protected static ?string $navigationIcon = 'heroicon-o-trophy';
    protected static string $view = 'filament.staff.pages.tahfidz-ranking';
    protected static ?string $navigationGroup = 'Kesiswaan & Karakter';
    protected static ?string $title = 'Peringkat Tahfidz';
    protected static ?int $navigationSort = 3;

    public string $search = '';
    public ?string $selectedClassId = null;

    public static function getNavigationGroup(): ?string
    {
        $user = auth()->user();
        if ($user?->hasRole('koordinator_madin')) {
            return 'Madrasah Diniyah (Madin)';
        }
        if ($user?->isQuranTeacher()) {
            return 'Fitur Guru Al-Qur\'an';
        }
        return 'Kesiswaan & Karakter';
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $instId = ($user?->institution_id && (int) $user->institution_id !== 1 && !$user->hasRole('superadmin'))
            ? (int) $user->institution_id
            : Institution::getActiveInstitutionId();

        $allClassrooms = Classroom::withoutGlobalScopes()
            ->when($instId && $instId !== 1, fn ($q) => $q->where('institution_id', $instId))
            ->orderBy('name')
            ->get();

        $filteredClassrooms = $this->selectedClassId
            ? $allClassrooms->where('id', (int) $this->selectedClassId)
            : $allClassrooms;

        $surahsMap = QuranAchievementResource::getSurahs();
        $rankings = [];

        foreach ($filteredClassrooms as $class) {
            $students = Student::withoutGlobalScopes()
                ->where('classroom_id', $class->id)
                ->when(trim($this->search) !== '', function ($q) {
                    $term = '%' . trim($this->search) . '%';
                    $q->where(function ($sub) use ($term) {
                        $sub->where('name', 'like', $term)
                            ->orWhere('nis', 'like', $term);
                    });
                })
                ->get();

            if ($students->isEmpty()) {
                if (trim($this->search) === '') {
                    $rankings[$class->name] = collect();
                }
                continue;
            }

            $studentIds = $students->pluck('id')->all();

            // Ambil seluruh riwayat setoran Ziyadah riil (mengabaikan catatan 'tidak_menyetor')
            $allZiyadahs = QuranAchievement::withoutGlobalScopes()
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('surah')
                ->where('surah', '!=', '')
                ->whereNotIn('surah', ['tidak_menyetor', 'Tidak Menyetor', '-'])
                ->where(function ($q) {
                    $q->where('type', 'ziyadah')
                      ->orWhere('type', 'like', '%ziyadah%')
                      ->orWhereNull('type');
                })
                ->orderBy('tanggal', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->groupBy('student_id');

            $enriched = $students->map(function (Student $student) use ($allZiyadahs, $surahsMap) {
                $records = $allZiyadahs->get($student->id, collect());
                $latest = $records->first();

                $ziyadahCount = $records->count();
                $avgScore = $records->whereNotNull('scale_score')->isNotEmpty()
                    ? round((float) $records->whereNotNull('scale_score')->avg('scale_score'), 1)
                    : null;

                // Rangkum riwayat surat & ayat yang pernah disetor (maks 5 terbaru agar tetap ringkas & jelas)
                $recentDetails = $records->take(5)->map(function (QuranAchievement $rec) use ($surahsMap) {
                    $surahKey = (string) $rec->surah;
                    $surahName = $surahsMap[$surahKey] ?? $surahKey;
                    $ayahStr = ($rec->ayah && $rec->ayah !== '-') ? $rec->ayah : null;

                    return [
                        'surah' => $surahName,
                        'ayah' => $ayahStr,
                        'juz' => $rec->juz,
                        'tanggal' => $rec->tanggal ? \Carbon\Carbon::parse($rec->tanggal)->translatedFormat('d/m') : null,
                        'label' => $ayahStr ? "{$surahName} ({$ayahStr})" : $surahName,
                    ];
                })->values()->all();

                $student->ziyadah_count = $ziyadahCount;
                $student->avg_score = $avgScore;
                $student->latest_ziyadah = $latest;
                $student->latest_ziyadah_text = $latest ? $latest->ziyadah_formatted : null;
                $student->latest_predikat = $latest?->predikat;
                $student->latest_score = $latest?->scale_score;
                $student->recent_ziyadah_details = $recentDetails;

                return $student;
            })->sort(function ($a, $b) {
                // Urutkan: 1. Jumlah Ziyadah terbanyak, 2. Rata-rata skor tertinggi, 3. Nama A-Z
                if ($a->ziyadah_count !== $b->ziyadah_count) {
                    return $b->ziyadah_count <=> $a->ziyadah_count;
                }
                if (($a->avg_score ?? -1) !== ($b->avg_score ?? -1)) {
                    return ($b->avg_score ?? -1) <=> ($a->avg_score ?? -1);
                }
                return strcmp((string) $a->name, (string) $b->name);
            })->values();

            $rankings[$class->name] = $enriched;
        }

        return [
            'rankings' => $rankings,
            'classrooms' => $allClassrooms,
        ];
    }
}

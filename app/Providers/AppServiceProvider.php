<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Models\CharacterScoreLog;
use App\Observers\CharacterScoreLogObserver;
use App\Models\StudentCase;
use App\Observers\StudentCaseObserver;
use App\Models\AttributeViolation;
use App\Observers\AttributeViolationObserver;
use App\Models\PrayerAttendance;
use App\Observers\PrayerAttendanceObserver;
use App\Models\MeetingMinute;
use App\Observers\MeetingMinuteObserver;
use App\Models\News;
use App\Observers\NewsObserver;
use App\Models\ParentSummon;
use App\Observers\ParentSummonObserver;
use App\Models\TeacherLeaveRequest;
use App\Observers\TeacherLeaveRequestObserver;
use App\Models\TeachingJournal;
use App\Observers\TeachingJournalObserver;
use App\Models\EmptyClassLog;
use App\Observers\EmptyClassLogObserver;
use App\Models\StudentViolationLog;
use App\Observers\StudentViolationLogObserver;
use App\Models\StudentAchievement;
use App\Observers\StudentAchievementObserver;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        CharacterScoreLog::observe(CharacterScoreLogObserver::class);
        StudentCase::observe(StudentCaseObserver::class);
        AttributeViolation::observe(AttributeViolationObserver::class);
        PrayerAttendance::observe(PrayerAttendanceObserver::class);
        MeetingMinute::observe(MeetingMinuteObserver::class);
        News::observe(NewsObserver::class);
        ParentSummon::observe(ParentSummonObserver::class);
        TeacherLeaveRequest::observe(TeacherLeaveRequestObserver::class);
        TeachingJournal::observe(TeachingJournalObserver::class);
        EmptyClassLog::observe(EmptyClassLogObserver::class);
        StudentViolationLog::observe(StudentViolationLogObserver::class);
        StudentAchievement::observe(StudentAchievementObserver::class);

        Gate::before(function ($user, $ability) {
            // 1. Hak Akses Mutlak (Superadmin)
            // Hanya Superadmin yang bisa melakukan APA SAJA (Create, Read, Update, Delete) di semua fitur
            if ($user->hasRole('superadmin')) {
                return true;
            }

            // 2. Hak Akses Pemantauan (Yayasan)
            // Yayasan bertugas melakukan pengawasan (Monitoring). 
            // Maka Yayasan diberi hak akses BACA (view, viewAny) ke seluruh data di sistem,
            // namun TIDAK BISA menambah/mengubah/menghapus data sekolah (kecuali diizinkan spesifik di Policy-nya).
            if ($user->hasAnyRole(['yayasan', 'ketua_yayasan', 'wakil_ketua_yayasan', 'sekretaris_yayasan'])) {
                if (in_array($ability, ['view', 'viewAny'])) {
                    return true;
                }
            }
            
            return null;
        });

        // Jadikan seluruh tombol aksi tabel & header/halaman yang memiliki ikon tampil sebagai ikon saja dengan tooltip saat hover
        \Filament\Tables\Actions\Action::configureUsing(function (\Filament\Tables\Actions\Action $action): void {
            $action
                ->iconButton()
                ->tooltip(function (\Filament\Tables\Actions\Action $act): ?string {
                    try {
                        return $act->getLabel();
                    } catch (\Throwable) {
                        return null;
                    }
                });
        });

        \Filament\Actions\Action::configureUsing(function (\Filament\Actions\Action $action): void {
            try {
                if (filled($action->getIcon())) {
                    $action
                        ->iconButton()
                        ->tooltip(function (\Filament\Actions\Action $act): ?string {
                            try {
                                return $act->getLabel();
                            } catch (\Throwable) {
                                return null;
                            }
                        });
                }
            } catch (\Throwable) {
                // Abaikan jika action belum memiliki nama/ikon saat konfigurasi awal
            }
        });

        // Tampilkan banner pengumuman jadwal libur sekolah di semua role & panel lembaga
        \Filament\Support\Facades\FilamentView::registerRenderHook(
            \Filament\View\PanelsRenderHook::CONTENT_START,
            fn (): string => view('components.holiday-banner')->render(),
        );
    }
}

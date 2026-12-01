<?php

namespace App\Filament\Staff\Resources\TeacherAttendanceResource\Pages;

use App\Filament\Staff\Resources\TeacherAttendanceResource;
use App\Filament\Staff\Widgets\TeacherAttendanceStatsOverviewWidget;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ManageTeacherAttendances extends ManageRecords
{
    protected static string $resource = TeacherAttendanceResource::class;

    public function mount(): void
    {
        parent::mount();

        $instId = \App\Models\Institution::getActiveInstitutionId();
        \App\Services\TeacherMissingJournalAttendanceService::syncIfNeeded($instId);
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TeacherAttendanceStatsOverviewWidget::class,
            \App\Filament\Staff\Widgets\TeacherMonthlyWorkloadWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('rekap_jam_guru')
                ->label('Laporan Rekap Jam Guru (Cetak / PDF)')
                ->icon('heroicon-m-printer')
                ->color('primary')
                ->modalHeading('Laporan Rekapitulasi Presensi & Beban Jam Mengajar Guru')
                ->modalWidth('7xl')
                ->form([
                    \Filament\Forms\Components\Grid::make(3)->schema([
                        \Filament\Forms\Components\Select::make('bulan')
                            ->label('Pilih Periode Bulan')
                            ->options([
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                            ])
                            ->default((int) date('m'))
                            ->searchable()
                            ->required()
                            ->live(),
                        \Filament\Forms\Components\Select::make('tahun')
                            ->label('Pilih Tahun')
                            ->options([
                                2024 => '2024',
                                2025 => '2025',
                                2026 => '2026',
                                2027 => '2027',
                                2028 => '2028',
                            ])
                            ->default((int) date('Y'))
                            ->searchable()
                            ->required()
                            ->live(),
                        \Filament\Forms\Components\Select::make('teacher_id')
                            ->label('Pencarian / Filter Guru')
                            ->placeholder('-- Semua Guru (Tampilkan Seluruh Rekap) --')
                            ->options(function () {
                                $instId = \App\Models\Institution::getActiveInstitutionId();
                                return \App\Models\User::getTeachersQuery($instId)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->live(),
                    ]),
                ])
                ->modalContent(function (array $data) {
                    $bulan = !empty($data['bulan']) ? (int) $data['bulan'] : (int) date('m');
                    $tahun = !empty($data['tahun']) ? (int) $data['tahun'] : (int) date('Y');
                    $teacherId = !empty($data['teacher_id']) ? (int) $data['teacher_id'] : null;
                    $instId = \App\Models\Institution::getActiveInstitutionId();
                    return view('filament.staff.modals.teacher-attendance-report', [
                        'selectedMonth' => $bulan,
                        'selectedYear' => $tahun,
                        'selectedTeacherId' => $teacherId,
                        'institutionId' => $instId,
                    ]);
                })
                ->modalSubmitAction(fn ($action) => $action
                    ->label('Cari / Tampilkan Data')
                    ->icon('heroicon-m-magnifying-glass')
                    ->color('primary')
                )
                ->action(function (Actions\Action $action, array $data) {
                    $bulan = !empty($data['bulan']) ? (int) $data['bulan'] : (int) date('m');
                    $tahun = !empty($data['tahun']) ? (int) $data['tahun'] : (int) date('Y');
                    \Filament\Notifications\Notification::make()
                        ->title('Data Rekapitulasi Berhasil Ditampilkan')
                        ->body("Menampilkan rekapitulasi presensi guru periode " . \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y') . ".")
                        ->success()
                        ->send();

                    $action->halt();
                })
                ->modalCancelActionLabel('Tutup'),

            Actions\Action::make('sync_alpha_jurnal')
                ->label('🔄 Cek & Sinkronkan Alpha Jurnal')
                ->icon('heroicon-m-arrow-path')
                ->color('danger')
                ->visible(fn () => Auth::user()?->hasAnyRole(['waka_kurikulum', 'kepala_sekolah', 'tata_usaha', 'superadmin']) ?? false)
                ->modalHeading('Sinkronisasi Presensi Alpha dari Jurnal Mengajar')
                ->modalDescription('Mencatat status Alpa otomatis untuk jadwal guru yang tidak memiliki inputan Jurnal Mengajar (atau Penilaian Al-Qur\'an bagi guru Qur\'an) dan tidak sedang izin/sakit/dinas luar.')
                ->form([
                    \Filament\Forms\Components\DatePicker::make('tanggal')
                        ->label('Tanggal Pengecekan')
                        ->default(\Carbon\Carbon::now('Asia/Jakarta')->toDateString())
                        ->maxDate(\Carbon\Carbon::now('Asia/Jakarta')->toDateString())
                        ->required(),
                    \Filament\Forms\Components\Toggle::make('sync_14_days')
                        ->label('Sekaligus sinkronkan 14 hari terakhir (hari KBM aktif)')
                        ->default(false),
                ])
                ->action(function (array $data) {
                    $instId = \App\Models\Institution::getActiveInstitutionId();
                    $tanggal = \Carbon\Carbon::parse($data['tanggal'], 'Asia/Jakarta')->toDateString();

                    if (!empty($data['sync_14_days'])) {
                        $count = \App\Services\TeacherMissingJournalAttendanceService::syncRecentRange($instId, 14, true, true);
                    } else {
                        $res = \App\Services\TeacherMissingJournalAttendanceService::syncDate($tanggal, $instId, true);
                        $count = $res['synced'] ?? 0;
                    }

                    \Filament\Notifications\Notification::make()
                        ->title('Sinkronisasi Alpha Jurnal Selesai')
                        ->body($count > 0
                            ? "Sebanyak {$count} sesi jadwal guru tanpa Jurnal Mengajar berhasil ditandai Alpa."
                            : 'Tidak ada jadwal baru tanpa jurnal yang perlu ditandai Alpa.')
                        ->color($count > 0 ? 'warning' : 'success')
                        ->send();

                    $this->resetTable();
                }),
        ];
    }

    public function getTabs(): array
    {
        $instId = \App\Models\Institution::getActiveInstitutionId();
        $alpaCount = \App\Models\TeacherAttendance::withoutGlobalScopes()
            ->where('institution_id', $instId)
            ->where('status', 'alpa')
            ->count();

        return [
            'semua' => Tab::make('Semua Presensi & Izin')
                ->icon('heroicon-m-list-bullet'),

            'hadir' => Tab::make('Masuk Mengajar')
                ->icon('heroicon-m-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['masuk', 'hadir'])),

            'alpa' => Tab::make('Alpa (Tanpa Jurnal)')
                ->icon('heroicon-m-x-circle')
                ->badge($alpaCount > 0 ? (string) $alpaCount : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'alpa')),

            'izin_sakit' => Tab::make('Izin & Sakit')
                ->icon('heroicon-m-calendar-days')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['izin', 'sakit', 'dinas_luar'])),

            'ada_pengganti' => Tab::make('Ada Guru Pengganti')
                ->icon('heroicon-m-user-plus')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('substitute_teacher_id')),

            'belum_ada_pengganti' => Tab::make('Belum Ada Pengganti')
                ->icon('heroicon-m-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['izin', 'sakit', 'alpa', 'dinas_luar'])->whereNull('substitute_teacher_id')),
        ];
    }
}

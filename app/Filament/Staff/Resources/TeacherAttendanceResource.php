<?php

namespace App\Filament\Staff\Resources;

use App\Filament\Staff\Resources\TeacherAttendanceResource\Pages;
use App\Models\TeacherAttendance;
use App\Models\Schedule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TeacherAttendanceResource extends Resource
{
    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        if ($user->isPureQuranTeacher()) {
            return true;
        }

        return $user->hasAnyRole([
            'tata_usaha', 'waka_kurikulum', 'kepala_sekolah', 'superadmin',
        ]);
    }

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(array_merge([
            'tata_usaha', 'waka_kurikulum', 'kepala_sekolah', 'superadmin',
            'guru_kelas', 'guru_mapel', 'wali_kelas'
        ], \App\Models\User::QURAN_TEACHER_ROLES));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasRole('superadmin') ?? false;
    }

    protected static ?string $model = TeacherAttendance::class;
    protected static ?string $navigationGroup = 'Akademik & Kurikulum';
    protected static ?string $navigationIcon = 'heroicon-o-check-circle';
    protected static ?string $modelLabel = 'Rekap Presensi & Izin Guru';
    protected static ?string $pluralModelLabel = 'Rekap Presensi & Izin Guru';
    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        if (auth()->user()?->isPureQuranTeacher()) {
            return 'Fitur Guru Al-Qur\'an';
        }

        if (auth()->user()?->hasRole('kepala_sekolah')) {
            return 'Manajemen Sekolah';
        }

        if (auth()->user()?->hasRole('tata_usaha')) {
            return 'Administrasi & Data Induk';
        }

        return 'Akademik & Kurikulum';
    }

    public static function getNavigationLabel(): string
    {
        if (auth()->user()?->isPureQuranTeacher()) {
            return 'Riwayat Presensi Mengajar';
        }

        return 'Rekap Presensi & Izin Guru';
    }

    public static function getNavigationSort(): ?int
    {
        if (auth()->user()?->isPureQuranTeacher()) {
            return 2;
        }

        if (auth()->user()?->hasRole('kepala_sekolah')) {
            return 10;
        }

        if (auth()->user()?->hasRole('tata_usaha')) {
            return 4;
        }

        return 5;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if (!$user) return $query->whereRaw('1 = 0');

        $instId = \App\Models\Institution::getActiveInstitutionId();
        $query->where('teacher_attendances.institution_id', $instId);

        if ($user->hasAnyRole(['tata_usaha', 'waka_kurikulum', 'kepala_sekolah', 'superadmin'])) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('teacher_id', $user->id)
              ->orWhere('substitute_teacher_id', $user->id);
        });
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Placeholder::make('info_presensi')
                    ->label('Sistem Pelaporan & Rekapitulasi Presensi Khusus Guru')
                    ->content('Fitur ini khusus difokuskan untuk pelaporan jam kehadiran mengajar guru (JP), beban mengajar efektif, perizinan guru, serta jam tugas guru pengganti (inval). Untuk rekapitulasi presensi siswa dikelola secara mandiri pada menu terpisah "Presensi & Izin Harian Siswa".')
                    ->columnSpanFull(),

                Forms\Components\Select::make('teacher_id')
                    ->label('Guru Utama (Yang Berhalangan / Mengajar)')
                    ->relationship('teacher', 'name', modifyQueryUsing: function (Builder $query) {
                        $instId = \App\Models\Institution::getActiveInstitutionId();
                        $query->where('institution_id', $instId);
                        if ($instId === 2) {
                            $query->where('name', 'not like', '%SD Islam%')
                                  ->where('name', 'not like', '% SD%')
                                  ->where('name', 'not like', '%Sekolah Dasar%')
                                  ->where('email', 'not like', '%_sd@%')
                                  ->where('username', 'not like', '%_sd%');
                        } elseif ($instId === 4) {
                            $query->where('name', 'not like', '%SMP Islam%')
                                  ->where('name', 'not like', '% SMP%')
                                  ->where('name', 'not like', '%Sekolah Menengah Pertama%')
                                  ->where('email', 'not like', '%_smp@%')
                                  ->where('username', 'not like', '%_smp%');
                        }
                        $query->whereHas('roles', fn ($q) => $q->whereIn('name', array_merge(['guru_mapel', 'wali_kelas', 'guru_kelas', 'guru', 'waka_kurikulum'], \App\Models\User::QURAN_TEACHER_ROLES)));
                    })
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),

                Forms\Components\DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->default(Carbon::today()->format('Y-m-d'))
                    ->live()
                    ->required(),

                Forms\Components\Select::make('schedule_id')
                    ->label('Jadwal Mengajar Terkait')
                    ->options(function (Forms\Get $get) {
                        $teacherId = $get('teacher_id');
                        $tanggal = $get('tanggal') ?: Carbon::today()->format('Y-m-d');
                        if (!$teacherId) return [];

                        $hari = Schedule::getIndonesianDayName($tanggal);
                        return Schedule::with(['classroom', 'subject'])
                            ->where('teacher_id', $teacherId)
                            ->where('hari', $hari)
                            ->orderBy('jam_ke')
                            ->get()
                            ->mapWithKeys(fn ($s) => [
                                $s->id => Schedule::getJamLabelWithTime($s->jam_ke) . " | Kelas {$s->classroom?->name} — {$s->subject?->name}"
                            ])
                            ->toArray();
                    })
                    ->searchable()
                    ->placeholder('Pilih jadwal mengajar atau kosongkan untuk izin harian...')
                    ->helperText('Pilih jam mengajar spesifik atau kosongkan jika izin berlaku seharian penuh tanpa jadwal tertentu.')
                    ->live()
                    ->afterStateUpdated(function (Forms\Set $set, $state) {
                        if (!$state) {
                            $set('classroom_id', null);
                            $set('subject_id', null);
                            $set('jam_ke', null);
                            return;
                        }
                        $schedule = Schedule::find($state);
                        if ($schedule) {
                            $set('classroom_id', $schedule->classroom_id);
                            $set('subject_id', $schedule->subject_id);
                            $set('jam_ke', $schedule->jam_ke);
                        }
                    }),

                Forms\Components\Select::make('status')
                    ->label('Status Kehadiran / Presensi')
                    ->options([
                        'masuk' => 'Masuk Mengajar',
                        'hadir' => 'Masuk / Hadir Mengajar',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alpa' => 'Alpa (Tanpa Keterangan)',
                        'dinas_luar' => 'Dinas Luar / Tugas',
                    ])
                    ->default('masuk')
                    ->searchable()
                    ->required()
                    ->live(),

                Forms\Components\Select::make('substitute_teacher_id')
                    ->label('Guru Pengganti (Inval)')
                    ->options(fn (Forms\Get $get) => \App\Models\User::getSubstituteTeacherOptions($get('teacher_id')))
                    ->searchable()
                    ->placeholder('Pilih guru pengganti atau Guru Piket...')
                    ->helperText('Pilih guru pengganti yang menggantikan kelas (akan mendapatkan jam inval), atau pilih "Guru Piket" jika digantikan oleh guru piket (guru piket tidak mendapatkan jam inval).'),

                Forms\Components\Textarea::make('keterangan')
                    ->label('Alasan / Catatan Izin')
                    ->placeholder('Contoh: Sakit flu, urusan keluarga, dinas luar workshop MGMP, dll...')
                    ->rows(2)
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('attachment')
                    ->label('Link Google Drive Surat Keterangan / Foto Bukti Izin (Opsional)')
                    ->placeholder('https://drive.google.com/file/d/.../view?usp=sharing')
                    ->url()
                    ->prefixIcon('heroicon-o-link')
                    ->helperText('Tautkan link Google Drive bukti surat izin/sakit/tugas untuk menghemat kapasitas hosting.')
                    ->maxLength(2048)
                    ->columnSpanFull(),

                Forms\Components\Hidden::make('classroom_id'),
                Forms\Components\Hidden::make('subject_id'),
                Forms\Components\Hidden::make('jam_ke'),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Rincian Presensi & Mengajar')
                    ->icon('heroicon-o-academic-cap')
                    ->schema([
                        Infolists\Components\TextEntry::make('tanggal')
                            ->label('Tanggal & Hari')
                            ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, d F Y')),
                        Infolists\Components\TextEntry::make('jam_ke')
                            ->label('Jam Pelajaran')
                            ->badge()
                            ->color('primary')
                            ->formatStateUsing(fn ($state) => ($state !== null && $state !== '') ? Schedule::getJamLabelWithTime($state) : 'Harian Penuh'),
                        Infolists\Components\TextEntry::make('teacher.name')
                            ->label('Guru Utama')
                            ->icon('heroicon-o-user'),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status Kehadiran')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'masuk', 'hadir' => 'success',
                                'izin' => 'warning',
                                'sakit', 'alpa' => 'danger',
                                'dinas_luar' => 'info',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn ($state, TeacherAttendance $record) => match ($state) {
                                'masuk', 'hadir' => $record->teaching_journal_id
                                    ? 'Masuk (Jurnal Mengajar)'
                                    : (str_contains((string) $record->keterangan, "Al-Qur'an") ? 'Masuk (Penilaian Qur\'an)' : 'Masuk'),
                                'izin' => 'Izin',
                                'sakit' => 'Sakit',
                                'alpa' => 'Alpa',
                                'dinas_luar' => 'Dinas Luar',
                                default => ucfirst($state),
                            }),
                        Infolists\Components\TextEntry::make('classroom.name')
                            ->label('Kelas')
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('subject.name')
                            ->label('Mata Pelajaran')
                            ->placeholder('-'),
                    ])->columns(2),

                Infolists\Components\Section::make('Guru Pengganti & Surat Bukti Perizinan')
                    ->icon('heroicon-o-shield-check')
                    ->schema([
                        Infolists\Components\TextEntry::make('substituteTeacher.name')
                            ->label('Guru Pengganti (Inval)')
                            ->badge()
                            ->color('info')
                            ->icon('heroicon-o-user-plus')
                            ->placeholder('Tidak ada guru pengganti'),
                        Infolists\Components\TextEntry::make('leaveRequest.status')
                            ->label('Status Persetujuan (ACC)')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'disetujui_wakakur', 'disetujui_kepsek', 'disetujui' => 'success',
                                'diajukan' => 'warning',
                                'ditolak' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'disetujui_wakakur', 'disetujui_kepsek', 'disetujui' => '✅ Sudah di-ACC (Waka Kurikulum)',
                                'diajukan' => '⏳ Menunggu ACC',
                                'ditolak' => '❌ Ditolak',
                                default => '-',
                            })
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('keterangan')
                            ->label('Alasan / Catatan Perizinan')
                            ->columnSpanFull()
                            ->placeholder('Tidak ada catatan khusus.'),
                        Infolists\Components\TextEntry::make('attachment')
                            ->label('Link Google Drive Surat / Bukti Lampiran')
                            ->icon(fn ($state) => filled($state) ? 'heroicon-m-arrow-top-right-on-square' : null)
                            ->color(fn ($state) => filled($state) ? 'primary' : 'gray')
                            ->badge(fn ($state) => filled($state))
                            ->formatStateUsing(fn ($state) => filled($state) ? 'Buka Bukti di Google Drive ↗' : 'Tidak ada lampiran surat/bukti.')
                            ->url(fn ($state) => filled($state) ? (str_starts_with($state, 'http') ? $state : asset('storage/' . $state)) : null, true)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')
                    ->label('Tanggal & Hari')
                    ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('d M Y') . ' (' . Schedule::getIndonesianDayName($state) . ')')
                    ->sortable(),
                Tables\Columns\TextColumn::make('jam_ke')
                    ->label('Jam Mengajar (JP)')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(function ($state, TeacherAttendance $record) {
                        if ($state !== null && $state !== '') {
                            return Schedule::getJamLabelWithTime($state) . ' (1 JP)';
                        }
                        if (in_array($record->status, ['masuk', 'hadir'])) {
                            return str_contains((string) $record->keterangan, "Al-Qur'an")
                                ? 'Sesi Al-Qur\'an (1 JP)'
                                : 'Presensi Masuk Harian';
                        }
                        return 'Izin Harian (Dinas/Sakit)';
                    })
                    ->description(function (TeacherAttendance $record) {
                        if ($record->jam_ke !== null && $record->jam_ke !== '') {
                            return str_contains((string) $record->keterangan, "Al-Qur'an")
                                ? 'Penilaian & Capaian Al-Qur\'an'
                                : 'Beban: 1 JP Mengajar';
                        }
                        return in_array($record->status, ['masuk', 'hadir']) ? 'Presensi Hadir' : 'Presensi Harian';
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('teacher.name')
                    ->searchable()
                    ->label('Guru Utama')
                    ->sortable(),
                Tables\Columns\TextColumn::make('classroom.name')
                    ->label('Kelas')
                    ->placeholder('-')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state, TeacherAttendance $record) => match ($state) {
                        'masuk', 'hadir' => $record->teaching_journal_id
                            ? 'Masuk (Jurnal)'
                            : (str_contains((string) $record->keterangan, "Al-Qur'an") ? 'Masuk (Penilaian Qur\'an)' : 'Masuk'),
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alpa' => 'Alpa',
                        'dinas_luar' => 'Dinas Luar',
                        default => ucfirst($state),
                    })
                    ->color(fn ($state) => match ($state) {
                        'masuk', 'hadir' => 'success',
                        'izin' => 'warning',
                        'sakit', 'alpa' => 'danger',
                        'dinas_luar' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('substituteTeacher.name')
                    ->label('Guru Pengganti (Inval)')
                    ->badge()
                    ->color(fn ($state) => str_contains(strtolower($state ?? ''), 'piket') ? 'warning' : ($state ? 'info' : 'gray'))
                    ->icon('heroicon-m-user-plus')
                    ->placeholder('-')
                    ->description(fn ($record) => $record->substituteTeacher ? (str_contains(strtolower($record->substituteTeacher->name), 'piket') ? 'Inval Guru Piket (Tanpa Jam Inval)' : 'Inval (+1 JP)') : null)
                    ->searchable(),
                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Alasan / Keterangan')
                    ->limit(28)
                    ->placeholder('-')
                    ->tooltip(fn ($record) => $record->keterangan),
                Tables\Columns\TextColumn::make('attachment')
                    ->label('Bukti')
                    ->formatStateUsing(fn ($state) => filled($state) ? 'Buka Bukti' : '-')
                    ->url(fn ($state) => filled($state) ? (str_starts_with($state, 'http') ? $state : asset('storage/' . $state)) : null, shouldOpenInNewTab: true)
                    ->icon(fn ($state) => filled($state) ? 'heroicon-m-arrow-top-right-on-square' : null)
                    ->color(fn ($state) => filled($state) ? 'primary' : 'gray')
                    ->badge(fn ($state) => filled($state))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('leaveRequest.status')
                    ->label('Status ACC')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'disetujui_wakakur', 'disetujui_kepsek', 'disetujui' => 'success',
                        'diajukan' => 'warning',
                        'ditolak' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'disetujui_wakakur', 'disetujui_kepsek', 'disetujui' => 'ACC',
                        'diajukan' => 'Menunggu ACC',
                        'ditolak' => 'Ditolak',
                        default => '-',
                    })
                    ->placeholder('-'),
            ])
            ->defaultSort('tanggal', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('teacher_id')
                    ->label('Guru Utama')
                    ->searchable()
                    ->preload()
                    ->options(function () {
                        $instId = \App\Models\Institution::getActiveInstitutionId();
                        return \App\Models\User::getTeachersQuery($instId)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->toArray();
                    }),
                Tables\Filters\SelectFilter::make('substitute_teacher_id')
                    ->label('Guru Pengganti (Inval)')
                    ->searchable()
                    ->preload()
                    ->options(fn () => \App\Models\User::getSubstituteTeacherOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->searchable()
                    ->options([
                        'masuk' => 'Masuk',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alpa' => 'Alpa',
                        'dinas_luar' => 'Dinas Luar',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            if ($data['value'] === 'masuk') {
                                $query->whereIn('status', ['masuk', 'hadir']);
                            } else {
                                $query->where('status', $data['value']);
                            }
                        }
                    }),
                Tables\Filters\SelectFilter::make('bulan')
                    ->label('Periode Bulan')
                    ->searchable()
                    ->options([
                        '01' => 'Januari',
                        '02' => 'Februari',
                        '03' => 'Maret',
                        '04' => 'April',
                        '05' => 'Mei',
                        '06' => 'Juni',
                        '07' => 'Juli',
                        '08' => 'Agustus',
                        '09' => 'September',
                        '10' => 'Oktober',
                        '11' => 'November',
                        '12' => 'Desember',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereMonth('tanggal', $data['value']);
                        }
                    }),
                Tables\Filters\SelectFilter::make('pengganti_status')
                    ->label('Status Guru Pengganti')
                    ->options([
                        'ada' => 'Ada Guru Pengganti',
                        'belum' => 'Belum Ada Pengganti',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === 'ada') {
                            $query->whereNotNull('substitute_teacher_id');
                        } elseif ($data['value'] === 'belum') {
                            $query->whereIn('status', ['izin', 'sakit', 'alpa', 'dinas_luar'])
                                  ->whereNull('substitute_teacher_id');
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Detail Rekap')
                    ->icon('heroicon-o-eye')
                    ->modalWidth('3xl'),

                Tables\Actions\DeleteAction::make()
                    ->label('Hapus')
                    ->visible(fn () => Auth::user()?->hasRole('superadmin') ?? false),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => Auth::user()?->hasRole('superadmin') ?? false),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTeacherAttendances::route('/')];
    }
}

<?php

namespace App\Filament\Staff\Resources;

use App\Filament\Staff\Resources\TeacherLeaveRequestResource\Pages;
use App\Models\TeacherLeaveRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class TeacherLeaveRequestResource extends Resource
{
    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(array_merge([
            'guru_mapel', 'guru_kelas', 'wali_kelas', 'koordinator_madin', 'bk', 
            'waka_kurikulum', 'waka_kesiswaan', 'kepala_sekolah', 'tata_usaha', 'sarpras', 'humas', 'superadmin'
        ], \App\Models\User::QURAN_TEACHER_ROLES));
    }

    public static function canCreate(): bool
    {
        if (Auth::user()?->hasRole('kepala_sekolah')) {
            return false;
        }
        return true;
    }

    public static function canEdit($record): bool
    {
        if (Auth::user()?->hasRole('kepala_sekolah')) {
            return false;
        }
        return parent::canEdit($record);
    }

    public static function canDelete($record): bool
    {
        if (Auth::user()?->hasRole('kepala_sekolah')) {
            return false;
        }
        return parent::canDelete($record);
    }

    protected static ?string $model = TeacherLeaveRequest::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $modelLabel = 'Perizinan Guru';

    public static function getNavigationGroup(): ?string
    {
        if (auth()->user()?->hasRole('waka_kurikulum')) {
            return 'Akademik & Kurikulum';
        }

        if (auth()->user()?->hasRole('kepala_sekolah')) {
            return 'Manajemen Sekolah';
        }

        if (auth()->user()?->hasRole('superadmin')) {
            return 'Manajemen Administrasi';
        }

        return 'Administrasi & Data Induk';
    }

    public static function getNavigationSort(): ?int
    {
        if (auth()->user()?->hasRole('waka_kurikulum')) {
            return 6;
        }

        if (auth()->user()?->hasRole('kepala_sekolah')) {
            return 9;
        }

        return null;
    }

    public static function getNavigationBadge(): ?string
    {
        if (auth()->user()?->hasAnyRole(['waka_kurikulum', 'superadmin', 'kepala_sekolah'])) {
            $instId = auth()->user()?->institution_id ?: 2;
            $count = TeacherLeaveRequest::where('status', 'diajukan')
                ->where('institution_id', $instId)
                ->count();
            return $count > 0 ? (string)$count : null;
        }

        return null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();
        if (!$user) return $query->whereRaw('1 = 0');

        $instId = \App\Models\Institution::getActiveInstitutionId();
        $query->where('teacher_leave_requests.institution_id', $instId);

        if ($user->hasAnyRole(['waka_kurikulum', 'kepala_sekolah', 'tata_usaha', 'superadmin'])) {
            return $query;
        }
        return $query->where('teacher_id', $user->id);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pengajuan Izin')
                    ->schema([
                        Forms\Components\Select::make('teacher_id')
                            ->label('Nama Guru')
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
                                $query->whereHas('roles', fn ($q) => $q->whereIn('name', array_merge(['guru_mapel', 'koordinator_madin', 'wali_kelas', 'guru_kelas', 'waka_kurikulum', 'guru'], \App\Models\User::QURAN_TEACHER_ROLES)));
                            })
                            ->default(Auth::id())
                            ->searchable()
                            ->preload()
                            ->visible(fn () => Auth::user()->hasAnyRole(['waka_kurikulum', 'kepala_sekolah', 'superadmin']))
                            ->dehydrated()
                            ->required(),

                        Forms\Components\Hidden::make('teacher_id')
                            ->default(Auth::id())
                            ->visible(fn () => !Auth::user()->hasAnyRole(['waka_kurikulum', 'kepala_sekolah', 'superadmin'])),

                        Forms\Components\Select::make('kategori_izin')
                            ->label('Kategori Izin')
                            ->options([
                                'dinas_luar' => '✈️ Dinas Luar / Tugas Luar (Wajib Guru Inval)',
                                'izin' => '📋 Izin Keperluan Pribadi / Keluarga',
                                'sakit' => '🏥 Sakit',
                            ])
                            ->default('izin')
                            ->required()
                            ->live()
                            ->helperText(fn (Forms\Get $get) => $get('kategori_izin') === 'dinas_luar'
                                ? '💡 Guru dinas luar kehadirannya dihitung HADIR dan wajib menginputkan jurnal mengajar. Presensi fisik siswa di kelas wajib diisi oleh Guru Inval.'
                                : null),

                        Forms\Components\Radio::make('tipe_izin')
                            ->label('Pilihan Waktu / Durasi Izin')
                            ->options([
                                'harian' => 'Izin Seharian Penuh / Rentang Beberapa Hari',
                                'jam_tertentu' => 'Izin Jam Pelajaran Tertentu (Di Jam Keberapa)',
                            ])
                            ->descriptions([
                                'harian' => 'Izin tidak mengajar seharian penuh atau beberapa hari (misal 1 hari, 2 hari, atau lebih).',
                                'jam_tertentu' => 'Izin hanya pada jam pelajaran tertentu (misal jam ke-1 s/d jam ke-3). Jam lainnya tetap wajib mengajar.',
                            ])
                            ->default('harian')
                            ->live()
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\DatePicker::make('tanggal_mulai')
                            ->label(fn (Forms\Get $get) => $get('tipe_izin') === 'jam_tertentu' ? 'Tanggal Izin' : 'Tanggal Mulai Izin')
                            ->default(now()->toDateString())
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                if ($get('tipe_izin') === 'jam_tertentu') {
                                    $set('tanggal_selesai', $state);
                                }
                            }),

                        Forms\Components\DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai Izin')
                            ->default(now()->toDateString())
                            ->required(fn (Forms\Get $get) => $get('tipe_izin') !== 'jam_tertentu')
                            ->visible(fn (Forms\Get $get) => $get('tipe_izin') !== 'jam_tertentu')
                            ->minDate(fn (Forms\Get $get) => $get('tanggal_mulai'))
                            ->helperText(function (Forms\Get $get) {
                                if (!$get('tanggal_mulai') || !$get('tanggal_selesai')) return null;
                                $start = \Carbon\Carbon::parse($get('tanggal_mulai'));
                                $end = \Carbon\Carbon::parse($get('tanggal_selesai'));
                                if ($end->lessThan($start)) return '⚠️ Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
                                $diff = $start->diffInDays($end) + 1;
                                return "Durasi Izin: {$diff} hari kalender.";
                            }),

                        Forms\Components\Fieldset::make('Pilihan Jam Pelajaran Yang Izin')
                            ->schema([
                                Forms\Components\CheckboxList::make('jam_ke')
                                    ->label('Centang Jam Pelajaran Yang Izin (Jam Keberapa & Keterangan Waktu):')
                                    ->options(\App\Models\Schedule::getJamOptions())
                                    ->columns(['default' => 1, 'sm' => 2, 'md' => 3, 'lg' => 4])
                                    ->helperText(function (Forms\Get $get) {
                                        $teacherId = $get('teacher_id') ?: Auth::id();
                                        $tanggal = $get('tanggal_mulai') ?: now()->toDateString();
                                        $hari = \App\Models\Schedule::getIndonesianDayName($tanggal);
                                        $schedules = \App\Models\Schedule::where('teacher_id', $teacherId)
                                            ->where('hari', $hari)
                                            ->with(['classroom', 'subject'])
                                            ->orderBy('jam_ke')
                                            ->get();

                                        if ($schedules->isEmpty()) {
                                            return "💡 Anda tidak memiliki jadwal mengajar pada hari {$hari} ({$tanggal}). Namun Anda tetap dapat mencentang jam dinas/tugas yang diizinkan.";
                                        }

                                        $schedText = $schedules->map(fn ($s) => \App\Models\Schedule::getJamLabelWithTime($s->jam_ke) . " [{$s->classroom?->name} - {$s->subject?->name}]")->implode(', ');
                                        return "📅 Jadwal Mengajar Anda pada {$hari}: {$schedText}";
                                    })
                                    ->required(fn (Forms\Get $get) => $get('tipe_izin') === 'jam_tertentu')
                                    ->columnSpanFull(),
                            ])
                            ->visible(fn (Forms\Get $get) => $get('tipe_izin') === 'jam_tertentu')
                            ->columnSpanFull(),

                        Forms\Components\Select::make('substitute_teacher_id')
                            ->label(fn (Forms\Get $get) => $get('kategori_izin') === 'dinas_luar' ? 'Guru Pengganti (Inval) *WAJIB*' : 'Guru Pengganti (Inval)')
                            ->options(fn (Forms\Get $get) => \App\Models\User::getSubstituteTeacherOptions($get('teacher_id') ?: Auth::id()))
                            ->searchable()
                            ->placeholder('Pilih Guru Pengganti atau Guru Piket...')
                            ->required(fn (Forms\Get $get) => $get('kategori_izin') === 'dinas_luar')
                            ->validationMessages([
                                'required' => 'Untuk tugas Dinas Luar, Anda wajib memilih Guru Pengganti (Inval)!',
                            ])
                            ->helperText(fn (Forms\Get $get) => $get('kategori_izin') === 'dinas_luar'
                                ? '⚠️ WAJIB: Untuk dinas luar, Anda wajib memilih Guru Inval. Guru Inval bertugas mengisi presensi fisik kehadiran siswa di kelas selama jam pelajaran Anda.'
                                : 'Pilih guru pengganti jika ada guru tertentu yang menggantikan (akan mendapatkan jam inval), atau pilih opsi "Guru Piket" jika kelas di-inval oleh guru piket (guru piket tidak mendapatkan jam inval).'),

                        Forms\Components\Textarea::make('alasan')
                            ->label('Alasan Izin')
                            ->placeholder('Jelaskan alasan perizinan (contoh: Sakit, Dinas Luar, Urusan Keluarga, dll)...')
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('supporting_letter')
                            ->label('Link Google Drive Surat Pendukung / Bukti Izin (Foto/Dokumen)')
                            ->placeholder('https://drive.google.com/file/d/.../view?usp=sharing')
                            ->url()
                            ->prefixIcon('heroicon-o-link')
                            ->helperText('Tautkan link Google Drive bukti foto atau dokumen surat izin untuk menghemat kapasitas hosting.')
                            ->maxLength(2048)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('status')
                            ->options([
                                'diajukan' => 'Diajukan',
                                'disetujui_wakakur' => 'Disetujui Waka Kurikulum (ACC)',
                                'ditolak' => 'Ditolak',
                            ])
                            ->default('diajukan')
                            ->disabled(fn () => !Auth::user()->hasAnyRole(['waka_kurikulum', 'superadmin']))
                            ->visible(fn () => Auth::user()->hasAnyRole(['waka_kurikulum', 'superadmin'])),

                        Forms\Components\Hidden::make('status')
                            ->default('diajukan')
                            ->visible(fn () => !Auth::user()->hasAnyRole(['waka_kurikulum', 'superadmin'])),
                    ])->columns(2),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Status Verifikasi & ACC')
                    ->description('Status persetujuan perizinan guru oleh Waka Kurikulum')
                    ->icon('heroicon-o-shield-check')
                    ->schema([
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status Persetujuan')
                            ->badge()
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->color(fn (string $state): string => match ($state) {
                                'diajukan' => 'warning',
                                'disetujui_wakakur', 'disetujui_kepsek', 'disetujui' => 'success',
                                'ditolak' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'diajukan' => '⏳ Belum di-ACC (Menunggu Waka Kurikulum)',
                                'disetujui_wakakur', 'disetujui', 'disetujui_kepsek' => '✅ Sudah di-ACC (Disetujui Waka Kurikulum)',
                                'ditolak' => '❌ Ditolak',
                                default => ucfirst($state),
                            }),
                        Infolists\Components\TextEntry::make('wakakurApprover.name')
                            ->label('Di-ACC Oleh (Waka Kurikulum)')
                            ->placeholder('Belum di-ACC')
                            ->icon('heroicon-o-check-badge'),
                        Infolists\Components\TextEntry::make('wakakur_approved_at')
                            ->label('Waktu di-ACC')
                            ->dateTime('d F Y - H:i WIB')
                            ->placeholder('-')
                            ->icon('heroicon-o-clock'),
                        Infolists\Components\TextEntry::make('substituteTeacher.name')
                            ->label('Guru Pengganti / Inval')
                            ->placeholder('Tidak ada guru pengganti')
                            ->icon('heroicon-o-user-plus')
                            ->badge()
                            ->color(fn ($state) => str_contains(strtolower($state ?? ''), 'piket') ? 'warning' : 'info'),
                    ])->columns(2),

                Infolists\Components\Section::make('Rincian Guru & Waktu Izin')
                    ->icon('heroicon-o-calendar-days')
                    ->schema([
                        Infolists\Components\TextEntry::make('teacher.name')
                            ->label('Nama Guru')
                            ->icon('heroicon-o-user'),
                        Infolists\Components\TextEntry::make('kategori_izin')
                            ->label('Kategori Izin')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'dinas_luar' => 'warning',
                                'sakit' => 'danger',
                                default => 'primary',
                            })
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'dinas_luar' => '✈️ Dinas Luar (Hadir & Wajib Inval)',
                                'sakit' => '🏥 Sakit',
                                default => '📋 Izin',
                            }),
                        Infolists\Components\TextEntry::make('tipe_izin')
                            ->label('Tipe / Durasi Izin')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state === 'jam_tertentu' ? 'Jam Pelajaran Tertentu' : 'Harian Penuh / Beberapa Hari')
                            ->color(fn ($state) => $state === 'jam_tertentu' ? 'info' : 'primary'),
                        Infolists\Components\TextEntry::make('tanggal_mulai')
                            ->label('Tanggal Izin')
                            ->icon('heroicon-o-calendar')
                            ->formatStateUsing(function ($record) {
                                $start = \Carbon\Carbon::parse($record->tanggal_mulai)->translatedFormat('l, d F Y');
                                if ($record->tipe_izin === 'jam_tertentu' || $record->tanggal_mulai == $record->tanggal_selesai) {
                                    return $start;
                                }
                                $end = \Carbon\Carbon::parse($record->tanggal_selesai)->translatedFormat('l, d F Y');
                                return "{$start} s/d {$end}";
                            }),
                        Infolists\Components\TextEntry::make('waktu_izin_label')
                            ->label('Rincian Jam / Durasi Izin')
                            ->badge()
                            ->color('primary'),
                        Infolists\Components\TextEntry::make('waktu_izin_detail')
                            ->label('Keterangan Jam Keberapa & Waktu Mengajar (WIB)')
                            ->visible(fn ($record) => $record->tipe_izin === 'jam_tertentu' && !empty($record->waktu_izin_detail))
                            ->columnSpanFull()
                            ->badge()
                            ->color('info'),
                    ])->columns(2),

                Infolists\Components\Section::make('Keperluan Izin ("Ngapain") & Berkas Pendukung')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Infolists\Components\TextEntry::make('alasan')
                            ->label('Keperluan / Alasan Perizinan ("Ngapain")')
                            ->columnSpanFull()
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->color('gray')
                            ->weight('medium'),
                        Infolists\Components\TextEntry::make('supporting_letter')
                            ->label('Link Google Drive Surat / Bukti Lampiran')
                            ->icon(fn ($state) => filled($state) ? 'heroicon-m-arrow-top-right-on-square' : null)
                            ->color(fn ($state) => filled($state) ? 'primary' : 'gray')
                            ->badge(fn ($state) => filled($state))
                            ->formatStateUsing(fn ($state) => filled($state) ? 'Buka Bukti di Google Drive ↗' : 'Tidak ada lampiran surat/foto.')
                            ->url(fn ($state) => filled($state) ? (str_starts_with($state, 'http') ? $state : asset('storage/' . $state)) : null, true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('teacher.name')
                    ->searchable()
                    ->sortable()
                    ->label('Guru'),
                Tables\Columns\TextColumn::make('kategori_izin')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'dinas_luar' => 'warning',
                        'sakit' => 'danger',
                        default => 'primary',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'dinas_luar' => '✈️ Dinas Luar',
                        'sakit' => '🏥 Sakit',
                        default => '📋 Izin',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('tipe_izin')
                    ->label('Tipe Izin')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'jam_tertentu' ? 'Jam Tertentu' : 'Harian')
                    ->color(fn ($state) => $state === 'jam_tertentu' ? 'info' : 'primary'),
                Tables\Columns\TextColumn::make('waktu_izin_label')
                    ->label('Waktu / Jam Izin')
                    ->badge()
                    ->color('primary')
                    ->tooltip(fn ($record) => $record->waktu_izin_detail),
                Tables\Columns\TextColumn::make('tanggal_mulai')
                    ->label('Tanggal')
                    ->formatStateUsing(function ($record) {
                        $start = \Carbon\Carbon::parse($record->tanggal_mulai)->translatedFormat('d M Y');
                        if ($record->tipe_izin === 'jam_tertentu' || $record->tanggal_mulai == $record->tanggal_selesai) {
                            return $start;
                        }
                        $end = \Carbon\Carbon::parse($record->tanggal_selesai)->translatedFormat('d M Y');
                        return "{$start} s/d {$end}";
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('substituteTeacher.name')
                    ->label('Guru Pengganti')
                    ->placeholder('-')
                    ->badge()
                    ->color(fn ($state) => str_contains(strtolower($state ?? ''), 'piket') ? 'warning' : 'gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('alasan')
                    ->label('Alasan')
                    ->limit(35)
                    ->tooltip(fn ($record) => $record->alasan),
                Tables\Columns\TextColumn::make('supporting_letter')
                    ->label('Bukti')
                    ->formatStateUsing(fn ($state) => filled($state) ? 'Buka Bukti' : '-')
                    ->url(fn ($state) => filled($state) ? (str_starts_with($state, 'http') ? $state : asset('storage/' . $state)) : null, shouldOpenInNewTab: true)
                    ->icon(fn ($state) => filled($state) ? 'heroicon-m-arrow-top-right-on-square' : null)
                    ->color(fn ($state) => filled($state) ? 'primary' : 'gray')
                    ->badge(fn ($state) => filled($state))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status ACC')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'diajukan' => 'warning',
                        'disetujui_wakakur', 'disetujui_kepsek', 'disetujui' => 'success',
                        'ditolak' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'diajukan' => 'Belum di-ACC',
                        'disetujui_wakakur', 'disetujui_kepsek', 'disetujui' => 'Sudah di-ACC (Wakakur)',
                        'ditolak' => 'Ditolak',
                        default => ucfirst($state),
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\Action::make('cetak_pdf')
                    ->label('Cetak Surat (PDF)')
                    ->icon('heroicon-o-printer')
                    ->color('danger')
                    ->url(fn (TeacherLeaveRequest $record): string => route('academic.leave-request.pdf', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\ViewAction::make()
                    ->label('Lihat Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalWidth('3xl'),
                Tables\Actions\EditAction::make()
                    ->visible(fn () => !Auth::user()->hasRole('kepala_sekolah'))
                    ->mutateFormDataUsing(function (array $data): array {
                        if (empty($data['tanggal_selesai']) || ($data['tipe_izin'] ?? 'harian') === 'jam_tertentu') {
                            $data['tanggal_selesai'] = $data['tanggal_mulai'] ?? now()->toDateString();
                        }
                        return $data;
                    }),
                Tables\Actions\Action::make('acc_wakakur')
                    ->label('ACC Wakakur')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (TeacherLeaveRequest $record) => $record->isDinasLuar() ? 'Konfirmasi ACC Dinas Luar Guru' : 'Konfirmasi ACC Perizinan Guru')
                    ->modalDescription(fn (TeacherLeaveRequest $record) => $record->isDinasLuar()
                        ? 'Setelah di-ACC oleh Waka Kurikulum, kehadiran guru dinas luar dihitung HADIR. Guru yang bersangkutan wajib menginputkan jurnal mengajar (tugas dinas), sedangkan presensi fisik siswa di kelas diisi oleh Guru Inval.'
                        : 'Setelah di-ACC oleh Waka Kurikulum, perizinan guru otomatis aktif. Guru yang bersangkutan tidak dapat mengisi jurnal mengajar pada waktu tersebut.')
                    ->visible(fn ($record) => Auth::user()->hasAnyRole(['waka_kurikulum', 'superadmin']) && $record->status === 'diajukan')
                    ->form([
                        Forms\Components\Select::make('substitute_teacher_id')
                            ->label(fn ($record) => $record?->isDinasLuar() ? 'Pilih Guru Pengganti (Inval) *WAJIB UNTUK DINAS LUAR*' : 'Pilih Guru Pengganti (Inval)')
                            ->options(fn ($record) => \App\Models\User::getSubstituteTeacherOptions($record?->teacher_id))
                            ->searchable()
                            ->placeholder('Pilih Guru Pengganti atau Guru Piket...')
                            ->required(fn ($record) => (bool) $record?->isDinasLuar())
                            ->validationMessages([
                                'required' => 'Pengajuan Dinas Luar wajib memiliki Guru Inval sebelum dapat di-ACC!',
                            ])
                            ->helperText(fn ($record) => $record?->isDinasLuar()
                                ? '⚠️ WAJIB: Pastikan Guru Inval telah ditentukan karena guru inval yang akan mengisi presensi kehadiran siswa di kelas.'
                                : 'Pilih guru pengganti yang akan mendapatkan jam inval sesuai jumlah JP, atau pilih opsi "Guru Piket" jika kelas di-inval oleh guru piket (guru piket tidak mendapatkan jam inval).')
                            ->default(fn ($record) => $record?->substitute_teacher_id),
                    ])
                    ->action(function ($record, array $data) {
                        $substituteId = $data['substitute_teacher_id'] ?? $record->substitute_teacher_id;
                        if ($record->isDinasLuar() && empty($substituteId)) {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal ACC: Guru Inval Wajib Ditentukan')
                                ->body('Pengajuan dinas luar wajib menetapkan Guru Inval pengganti sebelum dapat disetujui (ACC).')
                                ->danger()
                                ->persistent()
                                ->send();
                            return;
                        }

                        $record->update([
                            'status' => 'disetujui_wakakur',
                            'substitute_teacher_id' => $substituteId,
                            'wakakur_approved_by' => Auth::id(),
                            'wakakur_approved_at' => now(),
                        ]);

                        if ($record->isDinasLuar()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Dinas Luar Berhasil di-ACC')
                                ->body('Perizinan Dinas Luar telah disetujui Waka Kurikulum. Kehadiran guru dihitung HADIR. Guru yang bersangkutan wajib menginputkan jurnal mengajar, dan presensi siswa diisi oleh Guru Inval.')
                                ->success()
                                ->duration(8000)
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->title('Perizinan Berhasil di-ACC')
                                ->body('Perizinan telah disetujui (ACC) oleh Waka Kurikulum. Guru yang bersangkutan otomatis tidak dapat mengisi jurnal mengajar pada waktu tersebut.')
                                ->success()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Tolak Perizinan')
                    ->modalDescription('Apakah Anda yakin ingin menolak perizinan guru ini?')
                    ->visible(fn ($record) => Auth::user()->hasAnyRole(['waka_kurikulum', 'superadmin']) && $record->status === 'diajukan')
                    ->action(function ($record) {
                        $record->update(['status' => 'ditolak']);
                        \Filament\Notifications\Notification::make()
                            ->title('Perizinan Ditolak')
                            ->danger()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTeacherLeaveRequests::route('/'),
        ];
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }
}

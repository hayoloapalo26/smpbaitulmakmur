<?php

namespace App\Filament\Staff\Resources;

use App\Filament\Staff\Resources\SchoolHolidayResource\Pages;
use App\Models\SchoolHoliday;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SchoolHolidayResource extends Resource
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['waka_kurikulum', 'kepala_sekolah', 'superadmin']) ?? false;
    }

    protected static ?string $model = SchoolHoliday::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Akademik & Kurikulum';
    protected static ?string $navigationLabel = 'Jadwal Libur Sekolah';
    protected static ?string $modelLabel = 'Jadwal Libur';
    protected static ?string $pluralModelLabel = 'Jadwal Libur Sekolah';
    protected static ?int $navigationSort = 12;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('creator');
        $user = auth()->user();

        if ($user && !$user->hasRole('superadmin')) {
            $instId = $user->institution_id ?: 2;
            $query->where('institution_id', $instId);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Nama / Agenda Libur')
                    ->placeholder('Contoh: Libur Semester Ganjil / Libur Hari Raya')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Forms\Components\DatePicker::make('start_date')
                    ->label('Dari Tanggal')
                    ->required(),

                Forms\Components\DatePicker::make('end_date')
                    ->label('Sampai Tanggal')
                    ->afterOrEqual('start_date')
                    ->required(),

                Forms\Components\Textarea::make('description')
                    ->label('Keterangan Tambahan')
                    ->placeholder('Catatan tambahan untuk guru, staff, dan siswa (opsional)...')
                    ->rows(3)
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('is_active')
                    ->label('Aktifkan Pengumuman Libur')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Agenda Libur')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Dari Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Sampai Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('durasi')
                    ->label('Durasi')
                    ->badge()
                    ->color('warning')
                    ->state(fn (SchoolHoliday $r) => (Carbon::parse($r->start_date)->diffInDays(Carbon::parse($r->end_date)) + 1) . ' Hari'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Diinput Oleh')
                    ->placeholder('-'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSchoolHolidays::route('/'),
        ];
    }
}

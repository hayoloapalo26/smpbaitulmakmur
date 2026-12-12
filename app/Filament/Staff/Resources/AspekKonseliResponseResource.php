<?php

namespace App\Filament\Staff\Resources;

use App\Filament\Staff\Resources\AspekKonseliResponseResource\Pages;
use App\Models\AspekKonseliResponse;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AspekKonseliResponseResource extends Resource
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['bk', 'superadmin']) ?? false;
    }

    protected static ?string $model = AspekKonseliResponse::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Kesiswaan & Karakter';
    protected static ?string $modelLabel = 'Hasil Aspek Konseling';
    protected static ?string $pluralModelLabel = 'Data Aspek Konseling Siswa';
    protected static ?string $navigationLabel = 'Data Aspek Konseling Siswa';
    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['student.classroom', 'submitter']);
        $user = auth()->user();
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }
        if (!$user->hasRole('superadmin')) {
            $instId = $user->institution_id ?: 2;
            $query->where('aspek_konseli_responses.institution_id', $instId);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('student.classroom.name')
                    ->label('Kelas')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('submitter.name')
                    ->label('Diisi Via Akun')
                    ->placeholder('-')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Tanggal Isi')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_score')
                    ->label('Total "Iya"')
                    ->badge()
                    ->color('warning'),
                Tables\Columns\TextColumn::make('pribadi_count')
                    ->label('Pribadi')
                    ->state(fn (AspekKonseliResponse $r) => $r->getScoreForCategory('jawaban_pribadi')),
                Tables\Columns\TextColumn::make('sosial_count')
                    ->label('Sosial')
                    ->state(fn (AspekKonseliResponse $r) => $r->getScoreForCategory('jawaban_sosial')),
                Tables\Columns\TextColumn::make('belajar_count')
                    ->label('Belajar')
                    ->state(fn (AspekKonseliResponse $r) => $r->getScoreForCategory('jawaban_belajar')),
                Tables\Columns\TextColumn::make('karier_count')
                    ->label('Karier')
                    ->state(fn (AspekKonseliResponse $r) => $r->getScoreForCategory('jawaban_karier')),
                Tables\Columns\TextColumn::make('karakter_count')
                    ->label('Karakter BM')
                    ->state(fn (AspekKonseliResponse $r) => $r->getScoreForCategory('jawaban_karakter')),
                Tables\Columns\TextColumn::make('tahsin_tahfidz_count')
                    ->label('Tahsin & Tahfidz')
                    ->state(fn (AspekKonseliResponse $r) => $r->getScoreForCategory('jawaban_tahsin_tahfidz')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Lihat Detail'),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        $categories = AspekKonseliResponse::getCategories();
        $sections = [];

        foreach ($categories as $field => $cat) {
            $sections[] = Infolists\Components\Section::make($cat['label'])
                ->schema([
                    Infolists\Components\TextEntry::make($field)
                        ->label('Item Dijawab "Iya"')
                        ->state(function (AspekKonseliResponse $record) use ($field, $cat) {
                            $selected = array_map('intval', $record->$field ?? []);
                            if (empty($selected)) {
                                return 'Tidak ada item yang dijawab "Iya".';
                            }
                            $lines = [];
                            foreach ($selected as $no) {
                                if (isset($cat['questions'][$no])) {
                                    $lines[] = "• {$cat['questions'][$no]}";
                                }
                            }
                            return empty($lines) ? 'Tidak ada item yang dijawab "Iya".' : implode("\n", $lines);
                        })
                        ->markdown(),
                ])
                ->collapsible();
        }

        return $infolist->schema([
            Infolists\Components\Section::make('Informasi Siswa')
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('student.name')->label('Nama Siswa'),
                    Infolists\Components\TextEntry::make('student.classroom.name')->label('Kelas'),
                    Infolists\Components\TextEntry::make('submitted_at')->label('Tanggal Pengisian')->dateTime('d M Y, H:i'),
                ]),
            ...$sections,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAspekKonseliResponses::route('/'),
            'view'  => Pages\ViewAspekKonseliResponse::route('/{record}'),
        ];
    }
}

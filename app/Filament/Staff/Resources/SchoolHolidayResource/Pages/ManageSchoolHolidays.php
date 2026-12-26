<?php

namespace App\Filament\Staff\Resources\SchoolHolidayResource\Pages;

use App\Filament\Staff\Resources\SchoolHolidayResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSchoolHolidays extends ManageRecords
{
    protected static string $resource = SchoolHolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Jadwal Libur')
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}

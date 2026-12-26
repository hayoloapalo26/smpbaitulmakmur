<?php

namespace App\Models;

use Carbon\Carbon;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class SchoolHoliday extends Model
{
    use \App\Models\Traits\BelongsToInstitution;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'is_active'  => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SchoolHoliday $holiday) {
            if (empty($holiday->created_by)) {
                $holiday->created_by = Auth::id();
            }
            if (empty($holiday->institution_id)) {
                $holiday->institution_id = Institution::getActiveInstitutionId();
            }
        });

        static::created(function (SchoolHoliday $holiday) {
            if ($holiday->is_active) {
                $holiday->notifyInstitutionUsers();
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function getActiveHolidays(?int $institutionId = null): Collection
    {
        $instId = $institutionId ?: Institution::getActiveInstitutionId();
        $today = Carbon::today()->toDateString();

        return static::withoutGlobalScopes()
            ->where('is_active', true)
            ->where(function ($q) use ($instId) {
                $q->where('institution_id', $instId)
                  ->orWhereNull('institution_id');
            })
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date')
            ->get();
    }

    public function notifyInstitutionUsers(): void
    {
        $users = User::withoutGlobalScopes()
            ->where('is_active', true)
            ->when($this->institution_id, fn ($q) => $q->where('institution_id', $this->institution_id))
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        $startStr = Carbon::parse($this->start_date)->translatedFormat('d M Y');
        $endStr = Carbon::parse($this->end_date)->translatedFormat('d M Y');
        $body = "Sekolah libur ({$this->title}) dari tanggal {$startStr} sampai {$endStr}.";
        if (!empty($this->description)) {
            $body .= " Keterangan: {$this->description}";
        }

        foreach ($users as $user) {
            Notification::make()
                ->title('🏖️ Pengumuman Libur Sekolah')
                ->body($body)
                ->warning()
                ->sendToDatabase($user);
        }
    }
}

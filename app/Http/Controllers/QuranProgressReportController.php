<?php

namespace App\Http\Controllers;

use App\Filament\Staff\Resources\QuranAchievementResource;
use App\Models\QuranAchievement;
use App\Models\Student;
use App\Models\StudentGuardian;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QuranProgressReportController extends Controller
{
    public function __invoke(Request $request, int $student, ?int $achievement = null)
    {
        $user = $request->user();
        $ownReport = $user->hasRole('siswa') && (int) $user->student_id === $student;
        $familyReport = $user->hasRole('orang_tua') && StudentGuardian::where('student_id', $student)
            ->where(fn ($q) => $q->where('user_id', $user->id)
                ->when($user->guardian_id, fn ($q, $id) => $q->orWhere('guardian_id', $id)))
            ->exists();

        if ($ownReport || $familyReport) {
            $records = QuranAchievement::withoutGlobalScope('institution');
        } else {
            abort_unless(QuranAchievementResource::canAccess(), 403);
            $records = QuranAchievementResource::getEloquentQuery();
            abort_unless((clone $records)->where('student_id', $student)->exists(), 403);
        }

        $student = Student::withoutGlobalScope('institution')->findOrFail($student);
        $records = $records->with('teacher:id,name')->where('student_id', $student->id)
            ->when($achievement !== null, fn ($q) => $q->whereKey($achievement))
            ->orderBy('tanggal')->orderBy('id')->get();
        abort_if($achievement !== null && $records->isEmpty(), 404);

        $filename = 'progres-alquran-'.Str::slug($student->name).'-'.$student->id.'-'.($achievement ?? 'riwayat').'.pdf';
        return Pdf::loadView('pdf.quran-progress', compact('student', 'records', 'achievement'))
            ->setPaper('a4')->download($filename)->header('Cache-Control', 'private, no-store');
    }
}

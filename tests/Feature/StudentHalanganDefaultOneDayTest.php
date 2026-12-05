<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\DailyAttendance;
use App\Models\Institution;
use App\Models\PrayerAttendance;
use App\Models\Student;
use App\Models\StudentHalangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentHalanganDefaultOneDayTest extends TestCase
{
    use RefreshDatabase;

    private function createFemaleStudent(): array
    {
        Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        $user = User::create([
            'name' => 'Petugas Piket',
            'username' => 'petugas_piket',
            'email' => 'piket@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'institution_id' => 2,
            'name' => 'Kelas 7A',
            'tingkat' => '7',
        ]);

        $student = Student::create([
            'institution_id' => 2,
            'classroom_id' => $classroom->id,
            'nis' => '0501',
            'name' => 'Aisyah Putri',
            'jenis_kelamin' => 'P',
        ]);

        return [$student, $user];
    }

    public function test_halangan_without_tanggal_selesai_defaults_to_one_day(): void
    {
        [$student, $user] = $this->createFemaleStudent();
        $date = Carbon::parse('2026-12-05');

        $halangan = StudentHalangan::create([
            'student_id' => $student->id,
            'tanggal_mulai' => $date->toDateString(),
            'tanggal_selesai' => null,
            'catatan' => 'Halangan otomatis 1 hari',
            'recorded_by' => $user->id,
        ]);

        $this->assertEquals($date->toDateString(), Carbon::parse($halangan->tanggal_selesai)->toDateString());
        $this->assertTrue(StudentHalangan::isHalangan($student->id, $date->toDateString()));
        $this->assertFalse(StudentHalangan::isHalangan($student->id, $date->copy()->addDay()->toDateString()));

        $this->assertEquals(
            2,
            PrayerAttendance::withoutGlobalScopes()->where('student_id', $student->id)->count()
        );
        $this->assertEquals(
            1,
            DailyAttendance::withoutGlobalScopes()->where('student_id', $student->id)->count()
        );
    }

    public function test_halangan_with_explicit_multi_day_range_still_spans_requested_days(): void
    {
        [$student, $user] = $this->createFemaleStudent();
        $startDate = Carbon::parse('2026-12-05');
        $endDate = Carbon::parse('2026-12-07');

        StudentHalangan::create([
            'student_id' => $student->id,
            'tanggal_mulai' => $startDate->toDateString(),
            'tanggal_selesai' => $endDate->toDateString(),
            'catatan' => 'Halangan manual 3 hari',
            'recorded_by' => $user->id,
        ]);

        $this->assertTrue(StudentHalangan::isHalangan($student->id, '2026-12-05'));
        $this->assertTrue(StudentHalangan::isHalangan($student->id, '2026-12-06'));
        $this->assertTrue(StudentHalangan::isHalangan($student->id, '2026-12-07'));
        $this->assertFalse(StudentHalangan::isHalangan($student->id, '2026-12-08'));

        $this->assertEquals(
            6,
            PrayerAttendance::withoutGlobalScopes()->where('student_id', $student->id)->count()
        );
        $this->assertEquals(
            3,
            DailyAttendance::withoutGlobalScopes()->where('student_id', $student->id)->count()
        );
    }
}

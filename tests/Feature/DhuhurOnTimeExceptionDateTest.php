<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\DailyAttendance;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DhuhurOnTimeExceptionDateTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(): array
    {
        Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        $user = User::create([
            'name' => 'Guru Piket',
            'username' => 'guru_piket_test',
            'email' => 'piket_dhuhur@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'institution_id' => 2,
            'name' => 'Kelas 7B',
            'tingkat' => '7',
        ]);

        $student = Student::create([
            'institution_id' => 2,
            'classroom_id' => $classroom->id,
            'nis' => '0601',
            'name' => 'Muhammad Rafi',
            'jenis_kelamin' => 'L',
        ]);

        return [$student, $user];
    }

    public function test_dhuhur_on_2026_12_07_is_always_recorded_on_time_even_after_12_15(): void
    {
        [$student, $user] = $this->createStudent();

        $att = DailyAttendance::create([
            'institution_id' => 2,
            'student_id' => $student->id,
            'teacher_id' => $user->id,
            'tanggal' => '2026-12-07',
            'tipe_absen' => 'sholat_dhuhur',
            'status' => 'hadir',
            'waktu_kedatangan' => '12:40:00',
            'is_late' => true,
            'late_penalty_points' => 5,
        ]);

        $this->assertFalse($att->is_late);
        $this->assertEquals(0, $att->late_penalty_points);
    }

    public function test_dhuhur_on_other_dates_is_not_affected_by_exception(): void
    {
        [$student, $user] = $this->createStudent();

        $att = DailyAttendance::create([
            'institution_id' => 2,
            'student_id' => $student->id,
            'teacher_id' => $user->id,
            'tanggal' => '2026-12-08',
            'tipe_absen' => 'sholat_dhuhur',
            'status' => 'hadir',
            'waktu_kedatangan' => '12:40:00',
            'is_late' => true,
            'late_penalty_points' => 5,
        ]);

        $this->assertTrue($att->is_late);
        $this->assertEquals(5, $att->late_penalty_points);
    }

    public function test_artisan_command_marks_existing_records_on_2026_12_07_on_time(): void
    {
        [$student, $user] = $this->createStudent();

        $att = DailyAttendance::create([
            'institution_id' => 2,
            'student_id' => $student->id,
            'teacher_id' => $user->id,
            'tanggal' => '2026-12-07',
            'tipe_absen' => 'sholat_dhuhur',
            'status' => 'hadir',
            'waktu_kedatangan' => '12:35:00',
            'keterangan' => 'Terlambat Sholat Dhuhur (+20 menit, scan 12:35, batas 12:15)',
        ]);

        $this->artisan('attendance:dhuhur-on-time', ['date' => '2026-12-07'])
            ->assertExitCode(0);

        $att->refresh();
        $this->assertFalse($att->is_late);
        $this->assertStringContainsString('Tepat Waktu', (string) $att->keterangan);
    }
}

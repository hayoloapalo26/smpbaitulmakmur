<?php

namespace Tests\Feature;

use App\Filament\Staff\Resources\PresensiIzinSiswaResource;
use App\Models\Classroom;
use App\Models\DailyAttendance;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PresensiIzinTeacherDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_format_excused_badge_displays_recording_teacher_name(): void
    {
        $html = PresensiIzinSiswaResource::formatExcusedBadge('izin', 'Acara keluarga', 'Ustadz Ahmad Piket');

        $this->assertStringContainsString('📋 Izin', $html);
        $this->assertStringContainsString('Acara keluarga', $html);
        $this->assertStringContainsString('👤 Oleh: Ustadz Ahmad Piket', $html);
    }

    public function test_eloquent_query_eager_loads_recording_teacher_for_student_permission(): void
    {
        Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'guru_piket', 'guard_name' => 'web']);

        $guruPiket = User::create([
            'name' => 'Ustadzah Fatimah',
            'username' => 'fatimah_piket',
            'email' => 'fatimah@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $guruPiket->assignRole('guru_piket');

        $classroom = Classroom::create([
            'institution_id' => 2,
            'name' => 'Kelas 8A',
            'tingkat' => '8',
        ]);

        $student = Student::create([
            'institution_id' => 2,
            'classroom_id' => $classroom->id,
            'nis' => '0410',
            'name' => 'Aidil Adhar Pringadi',
            'jenis_kelamin' => 'L',
            'status_siswa' => 'aktif',
        ]);

        DailyAttendance::create([
            'institution_id' => 2,
            'student_id' => $student->id,
            'teacher_id' => $guruPiket->id,
            'tanggal' => '2026-12-05',
            'tipe_absen' => 'masuk',
            'status' => 'izin',
            'metode_absen' => 'manual',
            'keterangan' => 'Izin keperluan keluarga',
        ]);

        $this->actingAs($guruPiket);

        $loadedStudent = PresensiIzinSiswaResource::getEloquentQuery()->find($student->id);
        $excused = $loadedStudent?->getGeneralExcusedOnDate('2026-12-05');

        $this->assertNotNull($excused);
        $this->assertTrue($excused->relationLoaded('teacher'));
        $this->assertEquals('Ustadzah Fatimah', $excused->teacher?->name);
    }
}

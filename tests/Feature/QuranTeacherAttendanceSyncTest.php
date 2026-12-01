<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Institution;
use App\Models\QuranAchievement;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuranTeacherAttendanceSyncTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private Classroom $classroom;
    private User $guruQuran;
    private Student $santri1;
    private Student $santri2;
    private Student $santri3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'guru_alquran', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru_quran_tahfidz_dasar', 'guard_name' => 'web']);

        $this->guruQuran = User::create([
            'name' => 'Ustadz Ahmad Tahfidz',
            'username' => 'ahmad_tahfidz',
            'email' => 'ahmad.tahfidz@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $this->guruQuran->assignRole(['guru_alquran', 'guru_quran_tahfidz_dasar']);

        $this->classroom = Classroom::create([
            'institution_id' => 2,
            'name' => '7A',
            'tingkat' => '7',
        ]);

        $this->santri1 = Student::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'guru_quran_id' => $this->guruQuran->id,
            'kelas_quran' => 'tahfidz_dasar',
            'nis' => '10001',
            'name' => 'Santri Satu',
            'jenis_kelamin' => 'L',
        ]);

        $this->santri2 = Student::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'guru_quran_id' => $this->guruQuran->id,
            'kelas_quran' => 'tahfidz_dasar',
            'nis' => '10002',
            'name' => 'Santri Dua',
            'jenis_kelamin' => 'L',
        ]);

        $this->santri3 = Student::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'guru_quran_id' => $this->guruQuran->id,
            'kelas_quran' => 'tahfidz_dasar',
            'nis' => '10003',
            'name' => 'Santri Tiga',
            'jenis_kelamin' => 'P',
        ]);
    }

    public function test_input_penilaian_quran_otomatis_mencatat_satu_presensi_guru_per_sesi(): void
    {
        $this->actingAs($this->guruQuran);
        $tanggal = '2026-12-01';

        QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $this->santri1->id,
            'teacher_id' => $this->guruQuran->id,
            'program' => 'tahfidz_dasar',
            'juz' => 30,
            'surah' => '78',
            'ayah' => '1-10',
            'scale_score' => 92,
            'predikat' => 'Mumtaz',
            'tanggal' => $tanggal,
        ]);

        QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $this->santri2->id,
            'teacher_id' => $this->guruQuran->id,
            'program' => 'tahfidz_dasar',
            'juz' => 30,
            'surah' => '79',
            'ayah' => '1-15',
            'scale_score' => 88,
            'predikat' => 'Jayyid Jiddan',
            'tanggal' => $tanggal,
        ]);

        // Santri ketiga tidak setor, tetap dihitung dinilai oleh guru
        $tidakSetor = QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $this->santri3->id,
            'teacher_id' => $this->guruQuran->id,
            'program' => 'tahfidz_dasar',
            'surah' => 'tidak_menyetor',
            'ayah' => '-',
            'scale_score' => 75,
            'predikat' => 'Jayyid',
            'tanggal' => $tanggal,
        ]);

        $attendances = TeacherAttendance::withoutGlobalScopes()
            ->where('teacher_id', $this->guruQuran->id)
            ->whereDate('tanggal', $tanggal)
            ->get();

        // Harus hanya 1 presensi untuk rombel/hari ini, tidak menduplikasi 3 kali
        $this->assertCount(1, $attendances);
        $att = $attendances->first();
        $this->assertEquals('masuk', $att->status);
        $this->assertEquals(-1, $att->jam_ke);
        $this->assertEquals(2, $att->institution_id);
        $this->assertStringContainsString('3 santri', $att->keterangan);

        // Hapus 1 data santri -> presensi tetap ada dan keterangan terupdate ke 2 santri
        $tidakSetor->delete();
        $att->refresh();
        $this->assertEquals('masuk', $att->status);
        $this->assertStringContainsString('2 santri', $att->keterangan);
    }

    public function test_input_penilaian_quran_mengupgrade_scan_fingerspot_dan_mengikuti_jadwal_mengaji(): void
    {
        $this->actingAs($this->guruQuran);
        $tanggal = '2026-12-01'; // Selasa
        $subjectQuran = Subject::create([
            'institution_id' => 2,
            'name' => 'Tahfidz Al-Qur\'an',
            'kode' => 'THZ',
        ]);

        $schedule = Schedule::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $subjectQuran->id,
            'teacher_id' => $this->guruQuran->id,
            'hari' => 'Selasa',
            'jam_ke' => -1,
        ]);

        // Simulasikan scan fingerspot pagi lebih dulu (tanpa schedule_id & keterangan)
        TeacherAttendance::withoutGlobalScopes()->create([
            'institution_id' => 2,
            'teacher_id' => $this->guruQuran->id,
            'tanggal' => $tanggal,
            'status' => 'masuk',
        ]);

        QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $this->santri1->id,
            'teacher_id' => $this->guruQuran->id,
            'program' => 'tahfidz_dasar',
            'juz' => 30,
            'surah' => '78',
            'ayah' => '1-10',
            'scale_score' => 90,
            'predikat' => 'Mumtaz',
            'tanggal' => $tanggal,
        ]);

        $attendances = TeacherAttendance::withoutGlobalScopes()
            ->where('teacher_id', $this->guruQuran->id)
            ->whereDate('tanggal', $tanggal)
            ->get();

        $this->assertCount(1, $attendances);
        $att = $attendances->first();
        $this->assertEquals('masuk', $att->status);
        $this->assertEquals($schedule->id, $att->schedule_id);
        $this->assertEquals($subjectQuran->id, $att->subject_id);
        $this->assertEquals(-1, $att->jam_ke);
    }
}

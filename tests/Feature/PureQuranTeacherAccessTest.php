<?php

namespace Tests\Feature;

use App\Filament\Staff\Pages\TahfidzRanking;
use App\Filament\Staff\Resources\QuranAchievementResource;
use App\Filament\Staff\Resources\TeacherAttendanceResource;
use App\Filament\Staff\Resources\TeachingJournalResource;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\TeacherSubjectClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PureQuranTeacherAccessTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'guru_alquran', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru_quran_tahfidz_dasar', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru_mapel', 'guard_name' => 'web']);

        $this->classroom = Classroom::create([
            'institution_id' => 2,
            'name' => '7A',
            'tingkat' => '7',
        ]);
    }

    public function test_guru_quran_murni_tidak_bisa_mengakses_jurnal_mengajar_tetapi_fitur_quran_muncul(): void
    {
        $guruQuranMurni = User::create([
            'name' => 'Ustadz Hafidz Murni',
            'username' => 'hafidz_murni',
            'email' => 'hafidz@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'jabatan' => 'Guru Mengaji',
            'is_active' => true,
        ]);
        $guruQuranMurni->assignRole(['guru_alquran', 'guru_quran_tahfidz_dasar']);

        // Bahkan jika ditempatkan di Jam Mengaji 1 atau mapel Tahfidz, tetap dihitung Guru Al-Qur'an murni (non-mapel)
        $subjectTahfidz = Subject::create([
            'institution_id' => 2,
            'name' => 'Tahfidz Al-Qur\'an',
            'kode' => 'THZ',
        ]);

        Schedule::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $subjectTahfidz->id,
            'teacher_id' => $guruQuranMurni->id,
            'hari' => 'Selasa',
            'jam_ke' => -1,
        ]);

        $this->actingAs($guruQuranMurni);

        $this->assertTrue($guruQuranMurni->isPureQuranTeacher());
        $this->assertFalse(TeachingJournalResource::canAccess());
        $this->assertFalse(TeachingJournalResource::shouldRegisterNavigation());

        // Fitur sesuai rolenya harus aktif dan tampil
        $this->assertTrue(QuranAchievementResource::canAccess());
        $this->assertTrue(QuranAchievementResource::shouldRegisterNavigation());
        $this->assertTrue(TahfidzRanking::canAccess());
        $this->assertTrue(TahfidzRanking::shouldRegisterNavigation());
        $this->assertTrue(TeacherAttendanceResource::canAccess());
        $this->assertTrue(TeacherAttendanceResource::shouldRegisterNavigation());
        $this->assertEquals('Fitur Guru Al-Qur\'an', TeacherAttendanceResource::getNavigationGroup());
    }

    public function test_guru_quran_yang_juga_mengampu_mapel_tetap_bisa_mengakses_jurnal_mengajar(): void
    {
        $guruGanda = User::create([
            'name' => 'Ustadz Mapel & Qur\'an',
            'username' => 'guru_ganda',
            'email' => 'ganda@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $guruGanda->assignRole(['guru_alquran', 'guru_quran_tahfidz_dasar']);

        $subjectIpa = Subject::create([
            'institution_id' => 2,
            'name' => 'Ilmu Pengetahuan Alam',
            'kode' => 'IPA',
        ]);

        TeacherSubjectClass::create([
            'institution_id' => 2,
            'teacher_id' => $guruGanda->id,
            'subject_id' => $subjectIpa->id,
            'classroom_id' => $this->classroom->id,
        ]);

        $this->actingAs($guruGanda);

        $this->assertFalse($guruGanda->isPureQuranTeacher());
        $this->assertTrue(TeachingJournalResource::canAccess());
        $this->assertTrue(TeachingJournalResource::shouldRegisterNavigation());
        $this->assertTrue(QuranAchievementResource::canAccess());
    }
}

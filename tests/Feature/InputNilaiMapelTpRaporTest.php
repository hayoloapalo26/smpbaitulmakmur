<?php

namespace Tests\Feature;

use App\Filament\Staff\Pages\InputNilaiMapel;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Institution;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherSubjectClass;
use App\Models\TujuanPembelajaran;
use App\Models\User;
use App\Services\RaporCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InputNilaiMapelTpRaporTest extends TestCase
{
    use RefreshDatabase;

    public function test_input_nilai_mapel_saves_multiple_tp_ids_and_affects_rapor_description(): void
    {
        Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'guru_mapel', 'guard_name' => 'web']);

        $teacher = User::create([
            'name' => 'Guru Informatika',
            'username' => 'guru_inf',
            'email' => 'inf@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $teacher->assignRole('guru_mapel');

        $academicYear = AcademicYear::create([
            'name' => '2026/2027',
            'is_active' => true,
        ]);

        $subject = Subject::create([
            'institution_id' => 2,
            'kode' => 'INF',
            'name' => 'Informatika',
            'kelompok' => 'Muatan Nasional',
        ]);

        $classroom = Classroom::create([
            'institution_id' => 2,
            'name' => 'Kelas 7A',
            'tingkat' => '7',
        ]);

        TeacherSubjectClass::create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'classroom_id' => $classroom->id,
        ]);

        $student = Student::create([
            'institution_id' => 2,
            'classroom_id' => $classroom->id,
            'nis' => '0320',
            'name' => 'Adeeva Khanza Almeera',
            'jenis_kelamin' => 'P',
        ]);

        $cp = CapaianPembelajaran::create([
            'institution_id' => 2,
            'subject_id' => $subject->id,
            'kode_cp' => '1',
            'deskripsi_cp' => 'Berpikir Komputasional',
            'tingkat' => '7',
        ]);

        $tp1 = TujuanPembelajaran::create([
            'institution_id' => 2,
            'capaian_pembelajaran_id' => $cp->id,
            'subject_id' => $subject->id,
            'guru_id' => $teacher->id,
            'kode_tp' => '1.1',
            'materi' => 'Algoritma',
            'deskripsi_tp' => 'memahami konsep algoritma dan dekomposisi masalah',
            'kelas_tingkat' => '7',
            'status' => 'published',
        ]);

        $tp2 = TujuanPembelajaran::create([
            'institution_id' => 2,
            'capaian_pembelajaran_id' => $cp->id,
            'subject_id' => $subject->id,
            'guru_id' => $teacher->id,
            'kode_tp' => '1.2',
            'materi' => 'Pengolahan Data',
            'deskripsi_tp' => 'mengolah data menggunakan perangkat lunak pengolah angka',
            'kelas_tingkat' => '7',
            'status' => 'published',
        ]);

        $this->actingAs($teacher);

        $page = new InputNilaiMapel();
        $page->selectedAcademicYearId = $academicYear->id;
        $page->selectedSubjectId = $subject->id;
        $page->selectedClassroomId = $classroom->id;
        $page->selectedSemester = 'Ganjil';
        $page->selectedTpIds = [$tp1->id, $tp2->id];
        $page->scores = [
            $student->id => [
                'pengetahuan' => '90',
                'keterampilan' => '92',
                'sts' => '94',
                'sas' => '98',
            ],
        ];

        $page->saveScores();

        $savedGrades = Grade::where('student_id', $student->id)
            ->where('subject_id', $subject->id)
            ->get();

        $this->assertCount(4, $savedGrades);
        foreach ($savedGrades as $grade) {
            $this->assertEquals([$tp1->id, $tp2->id], $grade->tp_ids);
        }

        // Reload memastikan selectedTpIds termuat kembali
        $pageReload = new InputNilaiMapel();
        $pageReload->selectedAcademicYearId = $academicYear->id;
        $pageReload->selectedSubjectId = $subject->id;
        $pageReload->selectedClassroomId = $classroom->id;
        $pageReload->selectedSemester = 'Ganjil';
        $pageReload->loadStudentScores();

        $this->assertEqualsCanonicalizing([$tp1->id, $tp2->id], $pageReload->selectedTpIds);

        // Pastikan deskripsi Rapor terpengaruh oleh TP yang dipilih
        $rapor = RaporCalculationService::getRaporData($student, $academicYear->id, 'Ganjil', 'olah');
        $infRow = collect($rapor['subjects'])->firstWhere('name', 'Informatika');

        $this->assertNotNull($infRow);
        $this->assertEqualsCanonicalizing([$tp1->id, $tp2->id], $infRow['tp_ids']);
        $this->assertStringContainsString('memahami konsep algoritma dan dekomposisi masalah', $infRow['pengetahuan']['deskripsi']);
        $this->assertStringContainsString('mengolah data menggunakan perangkat lunak pengolah angka', $infRow['keterampilan']['deskripsi']);
    }
}

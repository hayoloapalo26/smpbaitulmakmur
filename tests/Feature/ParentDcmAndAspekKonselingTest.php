<?php

namespace Tests\Feature;

use App\Livewire\Portal\ParentDashboard;
use App\Models\AspekKonseliResponse;
use App\Models\Classroom;
use App\Models\DcmResponse;
use App\Models\Institution;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ParentDcmAndAspekKonselingTest extends TestCase
{
    use RefreshDatabase;

    private function createParentAndStudent(): array
    {
        Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'orang_tua', 'guard_name' => 'web']);

        $parent = User::create([
            'name' => 'Bapak Wali Santri',
            'username' => 'wali_santri',
            'email' => 'wali@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $parent->assignRole('orang_tua');

        $classroom = Classroom::create([
            'institution_id' => 2,
            'name' => 'Kelas 7A',
            'tingkat' => '7',
        ]);

        $student = Student::create([
            'institution_id' => 2,
            'classroom_id' => $classroom->id,
            'nis' => '0701',
            'name' => 'Zaidan Al-Farizi',
            'jenis_kelamin' => 'L',
        ]);

        StudentGuardian::create([
            'student_id' => $student->id,
            'user_id' => $parent->id,
        ]);

        return [$parent, $student];
    }

    public function test_aspek_konseli_categories_cover_all_six_domains(): void
    {
        $categories = AspekKonseliResponse::getCategories();

        $this->assertArrayHasKey('jawaban_pribadi', $categories);
        $this->assertArrayHasKey('jawaban_sosial', $categories);
        $this->assertArrayHasKey('jawaban_belajar', $categories);
        $this->assertArrayHasKey('jawaban_karier', $categories);
        $this->assertArrayHasKey('jawaban_karakter', $categories);
        $this->assertArrayHasKey('jawaban_tahsin_tahfidz', $categories);
    }

    public function test_parent_dashboard_can_submit_aspek_konseli_and_dcm_for_student(): void
    {
        [$parent, $student] = $this->createParentAndStudent();
        $this->actingAs($parent);

        $component = new ParentDashboard();
        $component->mount();

        // Uji Aspek Konseling (hanya Iya & Tidak)
        $component->setAspekAnswer('jawaban_pribadi', 1, 'ya');
        $component->setAspekAnswer('jawaban_pribadi', 2, 'tidak');
        $component->setAspekAnswer('jawaban_karakter', 120, 'ya');
        $component->setAspekAnswer('jawaban_tahsin_tahfidz', 153, 'ya');
        $component->submitAspekKonseli();

        $aspek = AspekKonseliResponse::where('student_id', $student->id)->first();
        $this->assertNotNull($aspek);
        $this->assertEquals($parent->id, $aspek->submitted_by);
        $this->assertEquals([1], $aspek->jawaban_pribadi);
        $this->assertEquals([120], $aspek->jawaban_karakter);
        $this->assertEquals([153], $aspek->jawaban_tahsin_tahfidz);
        $this->assertEquals(3, $aspek->total_score);

        // Uji DCM melalui akun orang tua
        $component->setDcmAnswer('jawaban_kesehatan', 1, 'ya');
        $component->setDcmAnswer('jawaban_kesehatan', 2, 'tidak');
        $component->dcmUraian1 = 'Sering kelelahan belajar malam';
        $component->submitDcm();

        $dcm = DcmResponse::where('student_id', $student->id)->first();
        $this->assertNotNull($dcm);
        $this->assertEquals([1], $dcm->jawaban_kesehatan);
        $this->assertEquals('Sering kelelahan belajar malam', $dcm->uraian_1);
    }
}

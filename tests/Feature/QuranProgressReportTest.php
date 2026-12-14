<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuranProgressReportTest extends TestCase
{
    public function test_student_downloads_their_own_report_and_cannot_request_another_students_data(): void
    {
        config(['database.default' => 'report_test', 'database.connections.report_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('quran_achievements', function (Blueprint $table) {
            $table->id();
            $table->integer('student_id');
            $table->date('tanggal');
        });
        DB::table('students')->insert(['id' => 1, 'name' => 'Santri Uji']);
        $user = new User();
        $user->forceFill(['id' => 10, 'student_id' => 1]);
        $user->setRelation('roles', new Collection([new Role(['name' => 'siswa', 'guard_name' => 'web'])]));
        $this->actingAs($user);

        $response = $this->get(route('report.quran-progress', 1));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        DB::table('quran_achievements')->insert([
            ['id' => 10, 'student_id' => 1, 'tanggal' => '2026-12-01'],
            ['id' => 20, 'student_id' => 2, 'tanggal' => '2026-12-01'],
        ]);
        $this->get(route('report.quran-progress', [1, 10]))->assertOk()->assertDownload();
        $this->get(route('report.quran-progress', 2))->assertForbidden();
        $this->get(route('report.quran-progress', [1, 20]))->assertNotFound();
    }
}

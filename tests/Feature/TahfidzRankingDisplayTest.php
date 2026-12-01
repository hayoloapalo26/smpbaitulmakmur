<?php

namespace Tests\Feature;

use App\Filament\Staff\Pages\TahfidzRanking;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\QuranAchievement;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TahfidzRankingDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_peringkat_tahfidz_menampilkan_surat_ayat_dan_skor(): void
    {
        Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'guru_alquran', 'guard_name' => 'web']);

        $guru = User::create([
            'name' => 'Ustadz Penguji',
            'username' => 'ustadz_penguji',
            'email' => 'penguji@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $guru->assignRole('guru_alquran');

        $kelas = Classroom::create([
            'institution_id' => 2,
            'name' => 'Kelas 7',
            'tingkat' => '7',
        ]);

        $santriTop = Student::create([
            'institution_id' => 2,
            'classroom_id' => $kelas->id,
            'guru_quran_id' => $guru->id,
            'kelas_quran' => 'tahfidz_dasar',
            'nis' => '0334',
            'name' => 'Jovanda Ulva',
            'jenis_kelamin' => 'P',
        ]);

        $santriSecond = Student::create([
            'institution_id' => 2,
            'classroom_id' => $kelas->id,
            'guru_quran_id' => $guru->id,
            'kelas_quran' => 'tahfidz_dasar',
            'nis' => '0336',
            'name' => 'Keanu Anfaasi',
            'jenis_kelamin' => 'L',
        ]);

        QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $santriTop->id,
            'teacher_id' => $guru->id,
            'program' => 'tahfidz_dasar',
            'juz' => 30,
            'surah' => '78',
            'ayah' => '1-20',
            'scale_score' => 92,
            'predikat' => 'Mumtaz',
            'tanggal' => '2026-11-30',
        ]);

        QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $santriTop->id,
            'teacher_id' => $guru->id,
            'program' => 'tahfidz_dasar',
            'juz' => 30,
            'surah' => '79',
            'ayah' => '1-15',
            'scale_score' => 96,
            'predikat' => 'Mumtaz',
            'tanggal' => '2026-12-01',
        ]);

        // Santri kedua tercatat tidak menyetor -> tidak boleh dihitung sebagai capaian ziyadah
        QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $santriSecond->id,
            'teacher_id' => $guru->id,
            'program' => 'tahfidz_dasar',
            'surah' => 'tidak_menyetor',
            'ayah' => '-',
            'scale_score' => 70,
            'predikat' => 'Jayyid',
            'tanggal' => '2026-12-01',
        ]);

        $this->actingAs($guru);

        $page = new class extends TahfidzRanking {
            public function exposeViewData(): array
            {
                return $this->getViewData();
            }
        };

        $data = $page->exposeViewData();
        $list = $data['rankings']['Kelas 7'];

        $this->assertCount(2, $list);
        $first = $list->first();
        $second = $list->last();

        $this->assertEquals($santriTop->id, $first->id);
        $this->assertEquals(2, $first->ziyadah_count);
        $this->assertEquals(94.0, $first->avg_score);
        $this->assertStringContainsString('An-Naziat', $first->latest_ziyadah_text);
        $this->assertStringContainsString('Ayat 1-15', $first->latest_ziyadah_text);
        $this->assertEquals('Mumtaz', $first->latest_predikat);

        $this->assertEquals($santriSecond->id, $second->id);
        $this->assertEquals(0, $second->ziyadah_count);
        $this->assertNull($second->latest_ziyadah_text);
    }
}

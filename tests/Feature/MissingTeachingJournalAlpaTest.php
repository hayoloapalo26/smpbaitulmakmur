<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Institution;
use App\Models\QuranAchievement;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAttendance;
use App\Models\TeacherLeaveRequest;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Services\TeacherMissingJournalAttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MissingTeachingJournalAlpaTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private Classroom $classroom;
    private Subject $subject;
    private User $guruAlpha;
    private User $guruHadir;
    private User $guruIzin;
    private User $guruQuran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::firstOrCreate(
            ['id' => 2],
            ['name' => 'SMP Islam Baitul Makmur', 'slug' => 'smp']
        );

        Role::firstOrCreate(['name' => 'guru_mapel', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru_alquran', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru_quran_tahfidz_dasar', 'guard_name' => 'web']);

        $this->classroom = Classroom::create([
            'institution_id' => 2,
            'name' => '7A',
            'tingkat' => '7',
        ]);

        $this->subject = Subject::create([
            'institution_id' => 2,
            'name' => 'Matematika',
            'kode' => 'MTK',
        ]);

        $this->guruAlpha = User::create([
            'name' => 'Guru Tidak Isi Jurnal',
            'username' => 'guru_alpha',
            'email' => 'alpha@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $this->guruAlpha->assignRole('guru_mapel');

        $this->guruHadir = User::create([
            'name' => 'Guru Isi Jurnal',
            'username' => 'guru_hadir',
            'email' => 'hadir@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $this->guruHadir->assignRole('guru_mapel');

        $this->guruIzin = User::create([
            'name' => 'Guru Izin Resmi',
            'username' => 'guru_izin',
            'email' => 'izin@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $this->guruIzin->assignRole('guru_mapel');

        $this->guruQuran = User::create([
            'name' => 'Ustadz Qur\'an',
            'username' => 'guru_quran',
            'email' => 'quran@smpi.test',
            'password' => Hash::make('password'),
            'institution_id' => 2,
            'is_active' => true,
        ]);
        $this->guruQuran->assignRole(['guru_alquran', 'guru_quran_tahfidz_dasar']);
    }

    public function test_guru_tidak_input_jurnal_otomatis_masuk_alpa_dan_berubah_masuk_jika_jurnal_diisi(): void
    {
        $yesterday = Carbon::now('Asia/Jakarta')->subDay();
        $dateStr = $yesterday->toDateString();
        $hari = Schedule::getIndonesianDayName($yesterday);

        // Buat jadwal kemarin (set created_at sebelum tanggal target)
        $schedAlpha = Schedule::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guruAlpha->id,
            'hari' => $hari,
            'jam_ke' => 1,
        ]);
        $schedAlpha->created_at = $yesterday->copy()->subDays(5);
        $schedAlpha->saveQuietly();

        $schedHadir = Schedule::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guruHadir->id,
            'hari' => $hari,
            'jam_ke' => 2,
        ]);
        $schedHadir->created_at = $yesterday->copy()->subDays(5);
        $schedHadir->saveQuietly();

        $schedIzin = Schedule::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guruIzin->id,
            'hari' => $hari,
            'jam_ke' => 3,
        ]);
        $schedIzin->created_at = $yesterday->copy()->subDays(5);
        $schedIzin->saveQuietly();

        $schedQuran = Schedule::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guruQuran->id,
            'hari' => $hari,
            'jam_ke' => -1,
        ]);
        $schedQuran->created_at = $yesterday->copy()->subDays(5);
        $schedQuran->saveQuietly();

        // 1. Guru Hadir menginput jurnal mengajar kemarin
        TeachingJournal::create([
            'institution_id' => 2,
            'teacher_id' => $this->guruHadir->id,
            'schedule_id' => $schedHadir->id,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $this->subject->id,
            'jam_ke' => 2,
            'tanggal' => $dateStr,
            'materi' => 'Aljabar Linear',
        ]);

        // 2. Guru Izin memiliki izin resmi kemarin
        TeacherLeaveRequest::create([
            'institution_id' => 2,
            'teacher_id' => $this->guruIzin->id,
            'tanggal_mulai' => $dateStr,
            'tanggal_selesai' => $dateStr,
            'kategori_izin' => 'izin',
            'alasan' => 'Keperluan keluarga',
            'status' => 'disetujui_kepsek',
        ]);

        // 3. Guru Al-Qur'an menginput Penilaian & Capaian Al-Qur'an kemarin
        $santri = Student::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'guru_quran_id' => $this->guruQuran->id,
            'kelas_quran' => 'tahfidz_dasar',
            'nis' => '10099',
            'name' => 'Santri Qur\'an',
            'jenis_kelamin' => 'L',
        ]);

        QuranAchievement::create([
            'institution_id' => 2,
            'student_id' => $santri->id,
            'teacher_id' => $this->guruQuran->id,
            'program' => 'tahfidz_dasar',
            'juz' => 30,
            'surah' => '78',
            'ayah' => '1-5',
            'scale_score' => 90,
            'predikat' => 'Mumtaz',
            'tanggal' => $dateStr,
        ]);

        // Jalankan sinkronisasi alpha jurnal
        $result = TeacherMissingJournalAttendanceService::syncDate($dateStr, 2, false);
        $this->assertEquals(1, $result['synced']);

        // Guru Alpha harus tercatat status 'alpa'
        $attAlpha = TeacherAttendance::withoutGlobalScopes()
            ->where('teacher_id', $this->guruAlpha->id)
            ->whereDate('tanggal', $dateStr)
            ->where('schedule_id', $schedAlpha->id)
            ->first();

        $this->assertNotNull($attAlpha);
        $this->assertEquals('alpa', $attAlpha->status);
        $this->assertStringContainsString('Alpha otomatis', $attAlpha->keterangan);

        // Guru Hadir tetap 'masuk'
        $attHadir = TeacherAttendance::withoutGlobalScopes()
            ->where('teacher_id', $this->guruHadir->id)
            ->whereDate('tanggal', $dateStr)
            ->first();
        $this->assertEquals('masuk', $attHadir->status);

        // Guru Izin tetap 'izin'
        $attIzin = TeacherAttendance::withoutGlobalScopes()
            ->where('teacher_id', $this->guruIzin->id)
            ->whereDate('tanggal', $dateStr)
            ->first();
        $this->assertEquals('izin', $attIzin->status);

        // Guru Qur'an tetap 'masuk' (bukan alpa)
        $attQuran = TeacherAttendance::withoutGlobalScopes()
            ->where('teacher_id', $this->guruQuran->id)
            ->whereDate('tanggal', $dateStr)
            ->first();
        $this->assertEquals('masuk', $attQuran->status);

        // Jika Guru Alpha akhirnya menginput Jurnal Mengajar susulan, status otomatis berubah dari 'alpa' ke 'masuk'
        TeachingJournal::create([
            'institution_id' => 2,
            'teacher_id' => $this->guruAlpha->id,
            'schedule_id' => $schedAlpha->id,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $this->subject->id,
            'jam_ke' => 1,
            'tanggal' => $dateStr,
            'materi' => 'Persamaan Kuadrat',
        ]);

        $attAlpha->refresh();
        $this->assertEquals('masuk', $attAlpha->status);
        $this->assertStringNotContainsString('Alpha otomatis', $attAlpha->keterangan);
    }

    public function test_hari_libur_tanpa_aktivitas_jurnal_tidak_ditandai_alpa(): void
    {
        $holiday = Carbon::now('Asia/Jakarta')->subDays(3);
        $dateStr = $holiday->toDateString();
        $hari = Schedule::getIndonesianDayName($holiday);

        $sched = Schedule::create([
            'institution_id' => 2,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guruAlpha->id,
            'hari' => $hari,
            'jam_ke' => 1,
        ]);
        $sched->created_at = $holiday->copy()->subDays(5);
        $sched->saveQuietly();

        // Tidak ada jurnal/quran sama sekali di tanggal tersebut -> bukan hari KBM aktif -> harus di-skip
        $result = TeacherMissingJournalAttendanceService::syncDate($dateStr, 2, false);
        $this->assertEquals(0, $result['synced']);

        $this->assertDatabaseMissing('teacher_attendances', [
            'teacher_id' => $this->guruAlpha->id,
            'status' => 'alpa',
        ]);
    }
}

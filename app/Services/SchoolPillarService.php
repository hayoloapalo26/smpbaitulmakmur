<?php

namespace App\Services;

use App\Models\BkWorkProgram;
use App\Models\Classroom;
use App\Models\DailyAttendance;
use App\Models\Grade;
use App\Models\HumasProgram;
use App\Models\Institution;
use App\Models\LearningPlan;
use App\Models\PrayerAttendance;
use App\Models\ProgramHumas;
use App\Models\ProgramKesiswaan;
use App\Models\ProgramKurikulum;
use App\Models\ProgramSarpras;
use App\Models\RaporGrade;
use App\Models\Rppm;
use App\Models\SchoolPillar;
use App\Models\SchoolPillarTask;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\TeacherCertificate;
use App\Models\TeacherSupervision;
use App\Models\TeachingJournal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class SchoolPillarService
{
    /**
     * Daftar 7 Pilar Konstituen yang menentukan ketercapaian Pilar 1 (Bidang Manajemen).
     * Sesuai ketentuan: Mutu Lulusan (2), Kurikulum (3), PTK (4), Kesiswaan (5),
     * Sarpras (6), Humas (8), dan BK (9).
     * Pilar Keuangan (7) tidak memiliki persentase dan tidak dimasukkan ke dalam agregasi.
     */
    public const PILLAR_1_CONSTITUENTS = [
        2 => [
            'order' => 2,
            'code' => '1.1',
            'name' => 'Pilar Mutu Lulusan',
            'role' => 'WKr / Tim Mutu',
            'route' => 'ketercapaian-profil-lulusan',
        ],
        3 => [
            'order' => 3,
            'code' => '1.2',
            'name' => 'Pilar Kurikulum & Pembelajaran',
            'role' => 'WKr',
            'route' => 'program-kurikulums',
        ],
        4 => [
            'order' => 4,
            'code' => '1.3',
            'name' => 'Pilar PTK (Pendidik dan Tenaga Kependidikan)',
            'role' => 'KS / Kepegawaian',
            'route' => 'teacher-profiles',
        ],
        5 => [
            'order' => 5,
            'code' => '1.4',
            'name' => 'Pilar Kesiswaan',
            'role' => 'WKs',
            'route' => 'program-kesiswaans',
        ],
        6 => [
            'order' => 6,
            'code' => '1.5',
            'name' => 'Pilar Sarpras (Sarana Prasarana)',
            'role' => 'SP',
            'route' => 'program-sarpras',
        ],
        8 => [
            'order' => 8,
            'code' => '1.6',
            'name' => 'Pilar Kehumasan',
            'role' => 'Hm',
            'route' => 'program-humas',
        ],
        9 => [
            'order' => 9,
            'code' => '1.7',
            'name' => 'Pilar Layanan Khusus / BK',
            'role' => 'BK',
            'route' => 'bk-work-programs',
        ],
    ];

    /**
     * Hitung data ketercapaian 9 Pilar secara menyeluruh dan terintegrasi.
     * Hanya 8 pilar yang memiliki persentase; Pilar Keuangan khusus monitoring pembayaran SPP tanpa persentase.
     *
     * @param int|null $institutionId
     * @param User|null $user
     * @return array
     */
    public static function getPillarsData(?int $institutionId = null, ?User $user = null): array
    {
        $user = $user ?? Auth::user();
        if (!$institutionId) {
            $institutionId = $user?->institution_id ?? 2; // Default SMP
        }

        // 1. Tentukan kode PIC role pengguna saat ini
        $picCodes = self::getUserPicCodes($user);
        $isKS = in_array('KS', $picCodes) || ($user && $user->hasAnyRole(['kepala_sekolah', 'superadmin', 'ketua_yayasan', 'pembina_yayasan']));

        // 2. Ambil data master pilar sekolah
        $rawPillars = SchoolPillar::query()
            ->when($institutionId, function ($q) use ($institutionId) {
                $q->where(function ($sub) use ($institutionId) {
                    $sub->where('institution_id', $institutionId);
                    if ($institutionId == 2 || $institutionId == 1) {
                        $sub->orWhereNull('institution_id');
                    }
                });
            })
            ->orderBy('order')
            ->with(['tasks' => fn($q) => $q->orderBy('order')])
            ->get();

        // Jika master pilar di database kosong, gunakan struktur default 9 pilar
        if ($rawPillars->isEmpty()) {
            $rawPillars = self::getDefaultPillarsCollection();
        }

        // 3. Hitung progress pilar 2 sampai 9 terlebih dahulu
        $calculatedPillars = [];
        foreach ($rawPillars as $pillar) {
            $order = (int) $pillar->order;
            if ($order === 1) {
                // Pilar 1 akan dihitung belakangan berdasarkan 7 pilar konstituen
                continue;
            }

            $resolved = self::resolveTasksForPillar($pillar, $institutionId, $user);
            $tasks = $resolved['tasks'];
            $total = count($tasks);
            $selesai = collect($tasks)->where('status', 'selesai')->count();

            // Aturan khusus: Pilar Keuangan (Order 7) persentasenya dihilangkan
            if ($order === 7) {
                $percentage = null;
                $hasPercentage = false;
                $pillarName = 'Keuangan (Data SPP Siswa)';
                // Hitung total tugas operasional pilar keuangan sebagai 1 tugas rekapitulasi utama,
                // agar tidak mendistorsi agregasi tugas operasional sekolah dengan puluhan baris data siswa
                $total = 1;
                $selesai = collect($tasks)->where('id', 'spp_summary_current_month')->where('status', 'selesai')->count();
            } else {
                $percentage = isset($resolved['custom_percentage'])
                    ? (int) $resolved['custom_percentage']
                    : ($total > 0 ? (int) round(($selesai / $total) * 100) : 0);
                $hasPercentage = true;
                $pillarName = $pillar->name;
            }

            $calculatedPillars[$order] = [
                'id' => $pillar->id ?? $order,
                'order' => $order,
                'name' => $pillarName,
                'total' => $total,
                'selesai' => $selesai,
                'percentage' => $percentage,
                'has_percentage' => $hasPercentage,
                'tasks' => collect($tasks),
            ];
        }

        // 4. Hitung Pilar 1 (Bidang Manajemen) berdasarkan 7 pilar konstituen
        $pillar1Model = $rawPillars->firstWhere('order', 1);
        $pilar1Data = self::calculatePilarManajemenComposite(
            $pillar1Model,
            $calculatedPillars,
            $institutionId,
            $user
        );

        // 5. Gabungkan seluruh 9 pilar berurutan dari Order 1 sampai 9
        $finalPillars = [];
        $finalPillars[1] = $pilar1Data;
        foreach ($calculatedPillars as $ord => $data) {
            $finalPillars[$ord] = $data;
        }
        ksort($finalPillars);

        // 6. Filter akses jika user non-KS hanya melihat tugas/pilar miliknya
        if (!$isKS && count($picCodes) > 0) {
            $finalPillars = array_filter($finalPillars, function ($pData) use ($picCodes) {
                $hasMatchingTask = collect($pData['tasks'])->contains(function ($task) use ($picCodes) {
                    $assigned = $task->assigned_role ?? '';
                    foreach ($picCodes as $code) {
                        if (str_contains($assigned, $code)) {
                            return true;
                        }
                    }
                    return false;
                });
                return $hasMatchingTask;
            });
        }

        return array_values($finalPillars);
    }

    /**
     * Hitung ketercapaian Pilar 1 (Bidang Manajemen) secara murni dari 7 pilar pendukung.
     */
    protected static function calculatePilarManajemenComposite(
        ?SchoolPillar $pillar1Model,
        array $calculatedPillars,
        int $institutionId,
        ?User $user
    ): array {
        $constituents = self::PILLAR_1_CONSTITUENTS;
        $percentages = [];
        $tasksPilar1 = [];
        $selesaiCount = 0;

        foreach ($constituents as $order => $meta) {
            $subPillar = $calculatedPillars[$order] ?? null;
            $pct = $subPillar ? (int) ($subPillar['percentage'] ?? 0) : 0;
            $percentages[] = $pct;

            // Indikator pilar konstituen dianggap tuntas jika memenuhi standar mutu minimal (KKM >= 75%)
            $isDone = ($pct >= 75);
            if ($isDone) {
                $selesaiCount++;
            }

            $url = self::resolveUrlForRoute($meta['route']);

            $tasksPilar1[] = (object) [
                'id' => 'composite_pilar_' . $order,
                'code' => $meta['code'],
                'name' => 'Ketercapaian ' . $meta['name'],
                'status' => $isDone ? 'selesai' : 'belum',
                'assigned_role' => $meta['role'],
                'is_sop_merah' => false,
                'desc' => "Ketercapaian: {$pct}% dari target 100% (Diambil langsung dari {$meta['name']})",
                'url' => $url,
                'percentage' => $pct,
            ];
        }

        // Rata-rata ketercapaian dari 7 pilar pendukung.
        // Jika ke-7 pilar mencapai indikator 100, maka Pilar 1 otomatis menjadi 100%.
        $totalConstituents = count($percentages);
        $compositePercentage = $totalConstituents > 0
            ? (int) round(array_sum($percentages) / $totalConstituents)
            : 0;

        // Batasi nilai persentase antara 0 sampai 100
        $compositePercentage = max(0, min(100, $compositePercentage));

        return [
            'id' => $pillar1Model?->id ?? 1,
            'order' => 1,
            'name' => $pillar1Model?->name ?? 'Bidang Manajemen',
            'total' => $totalConstituents, // 7 Indikator Pilar
            'selesai' => $selesaiCount,    // Jumlah pilar yang sudah tuntas 100%
            'percentage' => $compositePercentage,
            'has_percentage' => true,
            'tasks' => collect($tasksPilar1),
            'is_composite' => true,
        ];
    }

    /**
     * Resolusi tugas dan indikator riil untuk pilar 2 hingga 9 sesuai spesifikasi user.
     */
    protected static function resolveTasksForPillar(SchoolPillar $pillar, int $institutionId, ?User $user): array
    {
        $order = (int) $pillar->order;
        $tasks = [];
        $customPercentage = null;

        switch ($order) {
            case 2: // Mutu Lulusan
                // Ketercapaian pilar ini diambil dari 2 fitur:
                // 1. Fitur Nilai Akademik Siswa
                // 2. Fitur Input Prestasi Siswa
                $totalSiswa = Student::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count();

                // 1. Nilai Akademik Siswa
                $siswaDinilai = Student::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->where(function($q) {
                        $q->whereHas('grades')->orWhereHas('raporGrades');
                    })
                    ->count();

                $hasGrades = Grade::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->exists() || \App\Models\RaporGrade::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->exists();

                $pctAkademik = $totalSiswa > 0 
                    ? min(100, (int) round(($siswaDinilai / $totalSiswa) * 100))
                    : ($hasGrades ? 100 : 0);
                // Standar ketuntasan minimal KKM >= 75%
                $isAkademikDone = ($pctAkademik >= 75);

                // 2. Input Prestasi Siswa
                $targetPrestasi = max(1, Classroom::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count());

                $prestasiCount = StudentAchievement::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count();

                $pctPrestasi = min(100, (int) round(($prestasiCount / $targetPrestasi) * 100));
                $isPrestasiDone = ($pctPrestasi >= 75 || $prestasiCount > 0);

                $tasks = [
                    (object) [
                        'id' => 'mutu_lulusan_akademik',
                        'name' => 'Input Nilai Akademik Siswa',
                        'status' => $isAkademikDone ? 'selesai' : 'belum',
                        'code' => '2.1',
                        'assigned_role' => 'WKr / Guru Mapel',
                        'is_sop_merah' => false,
                        'desc' => "Ketercapaian Nilai Akademik: {$siswaDinilai} dari {$totalSiswa} siswa tuntas ({$pctAkademik}%)",
                        'url' => self::resolveUrlForRoute('grades'),
                        'percentage' => $pctAkademik,
                    ],
                    (object) [
                        'id' => 'mutu_lulusan_prestasi',
                        'name' => 'Input Prestasi Siswa (Akademik & Non-Akademik)',
                        'status' => $isPrestasiDone ? 'selesai' : 'belum',
                        'code' => '2.2',
                        'assigned_role' => 'WKs / WKr',
                        'is_sop_merah' => false,
                        'desc' => "Ketercapaian Prestasi: {$prestasiCount} prestasi tercatat dari target {$targetPrestasi} ({$pctPrestasi}%)",
                        'url' => self::resolveUrlForRoute('student-achievements'),
                        'percentage' => $pctPrestasi,
                    ],
                ];

                $customPercentage = (int) round(($pctAkademik + $pctPrestasi) / 2);
                break;

            case 3: // Bidang Kurikulum
                // Indikator pilar kurikulum 100% dari:
                // - Ketercapaian Program Kerja: 50%
                // - Fitur Inputan seluruh jurnal mengajar dari guru: 20%
                // - Fitur Inputan Perangkat Ajar dari seluruh guru: 20%
                // - Fitur Inputan Nilai dari seluruh guru ke siswa: 10%

                // 1. Program Kerja Kurikulum (Bobot 50%)
                $programs = self::filterByInstitution(ProgramKurikulum::query(), $institutionId, 'program_kurikulums')
                    ->where('nama_program', 'NOT LIKE', '%Dummy%')
                    ->orderBy('id', 'asc')
                    ->get();

                $totalProker = $programs->count();
                $doneProker = $programs->filter(function ($m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    return in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                })->count();
                $progressProker = $programs->filter(function ($m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    return in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                })->count();

                $pctProker = $totalProker > 0
                    ? min(100, (($doneProker + ($progressProker * 0.5)) / $totalProker) * 100)
                    : 0;
                $bobotProker = round(($pctProker / 100) * 50, 1);
                $isProkerDone = ($pctProker >= 75);

                // 2. Fitur Inputan Seluruh Jurnal Mengajar dari Guru (Bobot 20%)
                $activeTeachers = User::getTeachersQuery($institutionId)->count();
                $teachersWithJournal = TeachingJournal::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->distinct('teacher_id')
                    ->count('teacher_id');
                $totalJournals = TeachingJournal::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count();

                $pctJurnal = $activeTeachers > 0
                    ? min(100, (int) round(($teachersWithJournal / $activeTeachers) * 100))
                    : ($totalJournals > 0 ? 100 : 0);
                $bobotJurnal = round(($pctJurnal / 100) * 20, 1);
                $isJurnalDone = ($pctJurnal >= 75);

                // 3. Fitur Inputan Perangkat Ajar dari Seluruh Guru (Bobot 20%)
                $teachersWithRppm = Rppm::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->distinct('guru_id')
                    ->count('guru_id');
                $teachersWithLP = LearningPlan::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->distinct('penyusun_id')
                    ->count('penyusun_id');
                $teachersWithPerangkat = max($teachersWithRppm, $teachersWithLP);
                $totalPerangkat = Rppm::query()->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))->count()
                    + LearningPlan::query()->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))->count();

                $pctPerangkat = $activeTeachers > 0
                    ? min(100, (int) round(($teachersWithPerangkat / $activeTeachers) * 100))
                    : ($totalPerangkat > 0 ? 100 : 0);
                $bobotPerangkat = round(($pctPerangkat / 100) * 20, 1);
                $isPerangkatDone = ($pctPerangkat >= 75);

                // 4. Fitur Inputan Nilai dari Seluruh Guru ke Siswa (Bobot 10%)
                $totalSiswa = Student::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count();
                $studentsWithGrade = Grade::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->distinct('student_id')
                    ->count('student_id');
                $studentsWithRapor = RaporGrade::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->distinct('student_id')
                    ->count('student_id');
                $siswaDinilai = max($studentsWithGrade, $studentsWithRapor);

                $pctNilai = $totalSiswa > 0
                    ? min(100, (int) round(($siswaDinilai / $totalSiswa) * 100))
                    : (Grade::query()->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))->count() > 0 ? 100 : 0);
                $bobotNilai = round(($pctNilai / 100) * 10, 1);
                $isNilaiDone = ($pctNilai >= 75);

                // Akumulasi Bobot Pilar Kurikulum (50 + 20 + 20 + 10 = Max 100%)
                $customPercentage = min(100, max(0, (int) round($bobotProker + $bobotJurnal + $bobotPerangkat + $bobotNilai)));

                // 4 Indikator Utama Pilar Kurikulum
                $tasks = [
                    (object) [
                        'id' => 'kurikulum_proker',
                        'name' => 'Ketercapaian Program Kerja Kurikulum (Bobot 50%)',
                        'status' => $isProkerDone ? 'selesai' : 'belum',
                        'code' => '3.1',
                        'assigned_role' => 'WKr',
                        'is_sop_merah' => false,
                        'desc' => "Ketercapaian Proker: {$doneProker} selesai, {$progressProker} proses dari {$totalProker} program ({$pctProker}% - Kontribusi: {$bobotProker}% dari 50%)",
                        'url' => self::resolveUrlForRoute('program-kurikulums'),
                        'percentage' => (int) round($pctProker),
                    ],
                    (object) [
                        'id' => 'kurikulum_jurnal',
                        'name' => 'Input Jurnal Mengajar Seluruh Guru (Bobot 20%)',
                        'status' => $isJurnalDone ? 'selesai' : 'belum',
                        'code' => '3.2',
                        'assigned_role' => 'WKr / Seluruh Guru',
                        'is_sop_merah' => false,
                        'desc' => "Jurnal Mengajar: {$teachersWithJournal} dari {$activeTeachers} guru aktif ({$totalJournals} jurnal terinput, {$pctJurnal}% - Kontribusi: {$bobotJurnal}% dari 20%)",
                        'url' => self::resolveUrlForRoute('teaching-journals'),
                        'percentage' => $pctJurnal,
                    ],
                    (object) [
                        'id' => 'kurikulum_perangkat',
                        'name' => 'Input Perangkat Ajar Seluruh Guru (Bobot 20%)',
                        'status' => $isPerangkatDone ? 'selesai' : 'belum',
                        'code' => '3.3',
                        'assigned_role' => 'WKr / Seluruh Guru',
                        'is_sop_merah' => false,
                        'desc' => "Perangkat Ajar (RPPM/Modul): {$teachersWithPerangkat} dari {$activeTeachers} guru ({$totalPerangkat} modul, {$pctPerangkat}% - Kontribusi: {$bobotPerangkat}% dari 20%)",
                        'url' => self::resolveUrlForRoute('rppms'),
                        'percentage' => $pctPerangkat,
                    ],
                    (object) [
                        'id' => 'kurikulum_nilai',
                        'name' => 'Input Nilai Guru ke Siswa (Bobot 10%)',
                        'status' => $isNilaiDone ? 'selesai' : 'belum',
                        'code' => '3.4',
                        'assigned_role' => 'WKr / Guru Mapel',
                        'is_sop_merah' => false,
                        'desc' => "Input Nilai: {$siswaDinilai} dari {$totalSiswa} siswa telah dinilai ({$pctNilai}% - Kontribusi: {$bobotNilai}% dari 10%)",
                        'url' => self::resolveUrlForRoute('grades'),
                        'percentage' => $pctNilai,
                    ],
                ];

                // Rincian Program Kerja Kurikulum
                foreach ($programs as $m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    $isDone = in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                    $isProgress = in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                    $pct = $isDone ? 100 : ($isProgress ? 50 : 0);

                    $tasks[] = (object) [
                        'id' => 'dynamic_kurikulum_' . $m->id,
                        'name' => $m->nama_program,
                        'status' => $isDone ? 'selesai' : 'belum',
                        'code' => 'WKr',
                        'assigned_role' => 'WKr',
                        'is_sop_merah' => false,
                        'desc' => 'Program Kerja Kurikulum | Status: ' . ($m->status_pelaksanaan ?: 'Rencana') . ' | Sifat: ' . ($m->sifat ?? 'Terjadwal'),
                        'url' => self::resolveUrlForRoute('program-kurikulums'),
                        'percentage' => $pct,
                    ];
                }
                break;

            case 4: // PTK (Pendidik dan Tenaga Kependidikan)
                // Ketercapaian pilar ini diambil dari 2 fitur:
                // 1. Fitur Input Sertifikat Guru
                // 2. Fitur Input Profil / Data Guru
                $teachers = User::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->whereHas('roles', fn($q) => $q->whereNotIn('name', ['siswa', 'orang_tua']))
                    ->get();
                $totalGuru = $teachers->count();

                // 1. Input Profil / Data Guru
                $guruProfilLengkap = $teachers->filter(function($u) {
                    return !empty($u->name) && !empty($u->email) && (!empty($u->nuptk) || !empty($u->no_hp) || !empty($u->phone) || !empty($u->nip) || !empty($u->nik));
                })->count();
                $pctProfil = $totalGuru > 0 
                    ? min(100, (int) round(($guruProfilLengkap / $totalGuru) * 100))
                    : 0;
                $isProfilDone = ($pctProfil >= 75);

                // 2. Input Sertifikat Guru
                $guruPunyaSertifikat = TeacherCertificate::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->distinct('teacher_id')
                    ->count('teacher_id');
                $totalSertifikat = TeacherCertificate::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count();

                $pctSertifikat = $totalGuru > 0 
                    ? min(100, (int) round(($guruPunyaSertifikat / $totalGuru) * 100))
                    : ($totalSertifikat > 0 ? 100 : 0);
                $isSertifikatDone = ($pctSertifikat >= 75 || $totalSertifikat > 0);

                $tasks = [
                    (object) [
                        'id' => 'ptk_profil_guru',
                        'name' => 'Input Profil & Data Induk Guru',
                        'status' => $isProfilDone ? 'selesai' : 'belum',
                        'code' => '4.1',
                        'assigned_role' => 'KS / TU',
                        'is_sop_merah' => false,
                        'desc' => "Kelengkapan Profil: {$guruProfilLengkap} dari {$totalGuru} guru lengkap ({$pctProfil}%)",
                        'url' => self::resolveUrlForRoute('teacher-profiles'),
                        'percentage' => $pctProfil,
                    ],
                    (object) [
                        'id' => 'ptk_sertifikat_guru',
                        'name' => 'Input Sertifikat Guru & Pelatihan',
                        'status' => $isSertifikatDone ? 'selesai' : 'belum',
                        'code' => '4.2',
                        'assigned_role' => 'KS / Guru',
                        'is_sop_merah' => false,
                        'desc' => "Input Sertifikat: {$totalSertifikat} sertifikat ({$guruPunyaSertifikat} dari {$totalGuru} guru, {$pctSertifikat}%)",
                        'url' => self::resolveUrlForRoute('teacher-certificates'),
                        'percentage' => $pctSertifikat,
                    ],
                ];

                $customPercentage = (int) round(($pctProfil + $pctSertifikat) / 2);
                break;

            case 5: // Kesiswaan
                // Indikator pilar kesiswaan 100% dari:
                // - Ketercapaian program kerja: 50%
                // - Fitur Inputan Prestasi Siswa: 10%
                // - Fitur Presensi Harian Siswa: 10%
                // - Fitur Skor Karakter Siswa yang disekolah: 20% (akan full 20 persen jika seluruh siswa nilai karakternya rata-rata di angka 80 ke atas)
                // - Fitur Presensi Ibadah Siswa: 10% (mencapai 10 persen jika sholat siswa yang terlambat di bawah 90 persen jumlah siswa)

                // 1. Program Kerja Kesiswaan (Bobot 50%)
                $programs = self::filterByInstitution(ProgramKesiswaan::query(), $institutionId, 'program_kesiswaans')
                    ->where('nama_program', 'NOT LIKE', '%Dummy%')
                    ->orderBy('id', 'asc')
                    ->get();

                $totalProker = $programs->count();
                $doneProker = $programs->filter(function ($m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    return in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                })->count();
                $progressProker = $programs->filter(function ($m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    return in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                })->count();

                $pctProker = $totalProker > 0
                    ? min(100, (($doneProker + ($progressProker * 0.5)) / $totalProker) * 100)
                    : 0;
                $bobotProker = round(($pctProker / 100) * 50, 1);
                $isProkerDone = ($pctProker >= 75);

                // 2. Fitur Inputan Prestasi Siswa (Bobot 10%)
                $targetPrestasi = max(1, Classroom::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count());
                $prestasiCount = StudentAchievement::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count();

                $pctPrestasi = min(100, (int) round(($prestasiCount / $targetPrestasi) * 100));
                if ($prestasiCount > 0 && $pctPrestasi < 100) {
                    $pctPrestasi = max($pctPrestasi, 75);
                }
                $bobotPrestasi = round(($pctPrestasi / 100) * 10, 1);
                $isPrestasiDone = ($pctPrestasi >= 75 || $prestasiCount > 0);

                // 3. Fitur Presensi Harian Siswa (Bobot 10%)
                $totalSiswa = Student::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->count();
                $hadirCount = DailyAttendance::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->where('tipe_absen', 'masuk')
                    ->whereIn('status', ['hadir', 'masuk'])
                    ->count();
                $totalAbsen = DailyAttendance::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->where('tipe_absen', 'masuk')
                    ->count();

                $pctPresensi = $totalAbsen > 0
                    ? min(100, (int) round(($hadirCount / $totalAbsen) * 100))
                    : ($totalSiswa > 0 ? 100 : 0);
                $bobotPresensi = round(($pctPresensi / 100) * 10, 1);
                $isPresensiDone = ($pctPresensi >= 75);

                // 4. Fitur Skor Karakter Siswa di Sekolah (Bobot 20%)
                // Aturan: Full 20% jika seluruh siswa nilai karakternya rata-rata di angka 80 ke atas
                $avgCharacterScore = Student::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->avg('character_score');
                if ($avgCharacterScore === null) {
                    $avgCharacterScore = 80;
                }
                $avgScoreRound = round($avgCharacterScore, 1);

                if ($avgCharacterScore >= 80) {
                    $bobotKarakter = 20;
                    $pctKarakter = 100;
                    $isKarakterDone = true;
                } else {
                    $bobotKarakter = round(($avgCharacterScore / 80) * 20, 1);
                    $pctKarakter = (int) round(($avgCharacterScore / 80) * 100);
                    $isKarakterDone = false;
                }

                // 5. Fitur Presensi Ibadah Siswa (Bobot 10%)
                // Aturan: Mencapai 10% jika sholat siswa yang terlambat di bawah 90% jumlah siswa
                $totalSiswaCount = max(1, $totalSiswa);
                $latePrayerCount = DailyAttendance::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->whereIn('tipe_absen', ['sholat_dhuhur', 'sholat_ashar'])
                    ->where('is_late', true)
                    ->distinct('student_id')
                    ->count('student_id');

                $latePercentage = ($latePrayerCount / $totalSiswaCount) * 100;
                if ($latePercentage < 90) {
                    $bobotIbadah = 10;
                    $pctIbadah = 100;
                    $isIbadahDone = true;
                } else {
                    $bobotIbadah = max(0, round((100 - $latePercentage) / 10, 1));
                    $pctIbadah = max(0, (int) round(100 - $latePercentage));
                    $isIbadahDone = false;
                }

                // Akumulasi Bobot Pilar Kesiswaan (50 + 10 + 10 + 20 + 10 = Max 100%)
                $customPercentage = min(100, max(0, (int) round($bobotProker + $bobotPrestasi + $bobotPresensi + $bobotKarakter + $bobotIbadah)));

                // 5 Indikator Utama Pilar Kesiswaan
                $tasks = [
                    (object) [
                        'id' => 'kesiswaan_proker',
                        'name' => 'Ketercapaian Program Kerja Kesiswaan (Bobot 50%)',
                        'status' => $isProkerDone ? 'selesai' : 'belum',
                        'code' => '5.1',
                        'assigned_role' => 'WKs',
                        'is_sop_merah' => false,
                        'desc' => "Ketercapaian Proker: {$doneProker} selesai, {$progressProker} proses dari {$totalProker} program ({$pctProker}% - Kontribusi: {$bobotProker}% dari 50%)",
                        'url' => self::resolveUrlForRoute('program-kesiswaans'),
                        'percentage' => (int) round($pctProker),
                    ],
                    (object) [
                        'id' => 'kesiswaan_prestasi',
                        'name' => 'Input Prestasi Siswa (Bobot 10%)',
                        'status' => $isPrestasiDone ? 'selesai' : 'belum',
                        'code' => '5.2',
                        'assigned_role' => 'WKs',
                        'is_sop_merah' => false,
                        'desc' => "Prestasi Siswa: {$prestasiCount} prestasi tercatat dari target {$targetPrestasi} ({$pctPrestasi}% - Kontribusi: {$bobotPrestasi}% dari 10%)",
                        'url' => self::resolveUrlForRoute('student-achievements'),
                        'percentage' => $pctPrestasi,
                    ],
                    (object) [
                        'id' => 'kesiswaan_presensi',
                        'name' => 'Presensi Harian Siswa (Bobot 10%)',
                        'status' => $isPresensiDone ? 'selesai' : 'belum',
                        'code' => '5.3',
                        'assigned_role' => 'WKs / Wali Kelas',
                        'is_sop_merah' => false,
                        'desc' => "Presensi Masuk: {$hadirCount} hadir dari {$totalAbsen} catatan ({$pctPresensi}% - Kontribusi: {$bobotPresensi}% dari 10%)",
                        'url' => self::resolveUrlForRoute('daily-attendances'),
                        'percentage' => $pctPresensi,
                    ],
                    (object) [
                        'id' => 'kesiswaan_karakter',
                        'name' => 'Skor Karakter Siswa di Sekolah (Bobot 20%)',
                        'status' => $isKarakterDone ? 'selesai' : 'belum',
                        'code' => '5.4',
                        'assigned_role' => 'WKs / Seluruh Guru',
                        'is_sop_merah' => false,
                        'desc' => "Rata-rata Karakter: {$avgScoreRound} (Target minimal 80 untuk full 20% - Kontribusi: {$bobotKarakter}% dari 20%)",
                        'url' => self::resolveUrlForRoute('students'),
                        'percentage' => $pctKarakter,
                    ],
                    (object) [
                        'id' => 'kesiswaan_ibadah',
                        'name' => 'Presensi Ibadah Sholat Siswa (Bobot 10%)',
                        'status' => $isIbadahDone ? 'selesai' : 'belum',
                        'code' => '5.5',
                        'assigned_role' => 'WKs / Guru Piket',
                        'is_sop_merah' => false,
                        'desc' => "Keterlambatan Sholat: {$latePrayerCount} siswa terlambat (" . round($latePercentage, 1) . "% < target 90% - Kontribusi: {$bobotIbadah}% dari 10%)",
                        'url' => self::resolveUrlForRoute('daily-attendances'),
                        'percentage' => $pctIbadah,
                    ],
                ];

                // Rincian Program Kerja Kesiswaan
                foreach ($programs as $m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    $isDone = in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                    $isProgress = in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                    $pct = $isDone ? 100 : ($isProgress ? 50 : 0);

                    $tasks[] = (object) [
                        'id' => 'dynamic_kesiswaan_' . $m->id,
                        'name' => $m->nama_program,
                        'status' => $isDone ? 'selesai' : 'belum',
                        'code' => 'WKs',
                        'assigned_role' => 'WKs',
                        'is_sop_merah' => false,
                        'desc' => 'Program Kerja Kesiswaan | Status: ' . ($m->status_pelaksanaan ?: 'Rencana') . ' | Sifat: ' . ($m->sifat ?? 'Terjadwal'),
                        'url' => self::resolveUrlForRoute('program-kesiswaans'),
                        'percentage' => $pct,
                    ];
                }
                break;

            case 6: // Sarpras
                // Indikator pilar sarpras 100% dari Ketercapaian Program Kerja 100%
                $programs = self::filterByInstitution(ProgramSarpras::query(), $institutionId, 'program_sarpras')
                    ->where('nama_program', 'NOT LIKE', '%Dummy%')
                    ->orderBy('id', 'asc')
                    ->get();

                $totalProker = $programs->count();
                $doneProker = $programs->filter(function ($m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    return in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                })->count();
                $progressProker = $programs->filter(function ($m) {
                    $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                    return in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                })->count();

                $customPercentage = $totalProker > 0
                    ? min(100, (int) round((($doneProker + ($progressProker * 0.5)) / $totalProker) * 100))
                    : 0;

                if ($programs->isNotEmpty()) {
                    $tasks = $programs->map(function ($m) {
                        $rawStatus = strtolower($m->status_pelaksanaan ?? '');
                        $isDone = in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                        $isProgress = in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                        $pct = $isDone ? 100 : ($isProgress ? 50 : 0);

                        return (object) [
                            'id' => 'dynamic_sarpras_' . $m->id,
                            'name' => $m->nama_program,
                            'status' => $isDone ? 'selesai' : 'belum',
                            'code' => 'SP',
                            'assigned_role' => 'SP',
                            'is_sop_merah' => false,
                            'desc' => 'Program Kerja Sarpras (Bobot 100%) | Status: ' . ($m->status_pelaksanaan ?: 'Rencana') . ' | Sifat: ' . ($m->sifat ?? 'Terjadwal'),
                            'url' => self::resolveUrlForRoute('program-sarpras'),
                            'percentage' => $pct,
                        ];
                    })->all();
                } else {
                    $tasks = [];
                }
                break;

            case 7: // Keuangan & SPP Siswa
                // Sesuai permintaan user: persentase DIHILANGKAN.
                // Ketika diklik, menampilkan data siswa yang sudah membayar SPP atau belum per bulannya.
                $students = Student::query()
                    ->when($institutionId, fn($q) => $q->where('institution_id', $institutionId))
                    ->with(['classroom', 'sppPayments'])
                    ->orderBy('name')
                    ->get();

                $currentMonthName = Carbon::now()->translatedFormat('F');
                $totalSiswa = $students->count();
                $lunasCount = $students->filter(fn($st) => (bool) $st->is_administrasi_lunas)->count();
                $belumLunasCount = max(0, $totalSiswa - $lunasCount);

                $tasks = [];
                // Ringkasan SPP per bulan berjalan sebagai 1 tugas utama
                $tasks[] = (object) [
                    'id' => 'spp_summary_current_month',
                    'name' => "Rekapitulasi SPP Bulan {$currentMonthName}",
                    'status' => $belumLunasCount === 0 && $totalSiswa > 0 ? 'selesai' : 'belum',
                    'code' => 'SPP',
                    'assigned_role' => 'TU / Keuangan',
                    'is_sop_merah' => false,
                    'desc' => "Status: {$lunasCount} Lunas, {$belumLunasCount} Belum Lunas (Total: {$totalSiswa} Siswa)",
                    'url' => self::resolveUrlForRoute('students'),
                ];

                // Daftar status pembayaran SPP per siswa untuk rincian expand
                foreach ($students as $st) {
                    $isLunas = (bool) $st->is_administrasi_lunas;
                    $tasks[] = (object) [
                        'id' => 'spp_student_' . $st->id,
                        'name' => $st->name . ' (' . ($st->classroom?->name ?? 'Tanpa Kelas') . ')',
                        'status' => $isLunas ? 'selesai' : 'belum',
                        'code' => 'NIS: ' . ($st->nis ?: '-'),
                        'assigned_role' => 'TU',
                        'is_sop_merah' => !$isLunas,
                        'desc' => $isLunas 
                            ? "Pembayaran SPP Bulan {$currentMonthName}: Lunas" 
                            : "Pembayaran SPP Bulan {$currentMonthName}: Belum Membayar",
                        'url' => self::resolveUrlForRoute('students'),
                    ];
                }
                break;

            case 8: // Humas
                // Indikator pilar humas 100% dari Ketercapaian Program Kerja 100%
                $programs = self::filterByInstitution(ProgramHumas::query(), $institutionId, 'program_humas')
                    ->where('nama_program', 'NOT LIKE', '%Dummy%')
                    ->orderBy('id', 'asc')
                    ->get();
                if ($programs->isEmpty()) {
                    $programs = self::filterByInstitution(HumasProgram::query(), $institutionId, 'humas_programs')
                        ->where('nama', 'NOT LIKE', '%Dummy%')
                        ->orderBy('id', 'asc')
                        ->get();
                }

                $totalProker = $programs->count();
                $doneProker = $programs->filter(function ($m) {
                    $rawStatus = '';
                    if (isset($m->status_pelaksanaan)) {
                        $rawStatus = strtolower($m->status_pelaksanaan);
                    } elseif (isset($m->status)) {
                        $rawStatus = strtolower($m->status);
                    }
                    return in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                })->count();
                $progressProker = $programs->filter(function ($m) {
                    $rawStatus = '';
                    if (isset($m->status_pelaksanaan)) {
                        $rawStatus = strtolower($m->status_pelaksanaan);
                    } elseif (isset($m->status)) {
                        $rawStatus = strtolower($m->status);
                    }
                    return in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                })->count();

                $customPercentage = $totalProker > 0
                    ? min(100, (int) round((($doneProker + ($progressProker * 0.5)) / $totalProker) * 100))
                    : 0;

                if ($programs->isNotEmpty()) {
                    $tasks = $programs->map(function ($m) {
                        $rawStatus = '';
                        if (isset($m->status_pelaksanaan)) {
                            $rawStatus = strtolower($m->status_pelaksanaan);
                        } elseif (isset($m->status)) {
                            $rawStatus = strtolower($m->status);
                        }
                        $isDone = in_array($rawStatus, ['selesai', 'terlaksana', 'sudah']);
                        $isProgress = in_array($rawStatus, ['sedang berjalan', 'berjalan', 'proses']);
                        $pct = $isDone ? 100 : ($isProgress ? 50 : 0);

                        return (object) [
                            'id' => 'dynamic_humas_' . $m->id,
                            'name' => $m->nama_program ?? ($m->nama ?? 'Program Kerja Humas'),
                            'status' => $isDone ? 'selesai' : 'belum',
                            'code' => 'Hm',
                            'assigned_role' => 'Hm',
                            'is_sop_merah' => false,
                            'desc' => 'Program Kerja Humas (Bobot 100%) | Status: ' . ($m->status_pelaksanaan ?? ($m->status ?? 'Rencana')) . ' | Sinergi Sekolah & Masyarakat',
                            'url' => self::resolveUrlForRoute('program-humas'),
                            'percentage' => $pct,
                        ];
                    })->all();
                } else {
                    $tasks = [];
                }
                break;

            case 9: // Layanan Khusus / BK
                // Indikator pilar BK 100% dari Ketercapaian Program Kerja 100%
                $programs = self::filterByInstitution(BkWorkProgram::query(), $institutionId, 'bk_work_programs')
                    ->where('judul_program', 'NOT LIKE', '%Dummy%')
                    ->orderBy('id', 'asc')
                    ->get();

                $totalProker = $programs->count();
                $doneProker = $programs->filter(function ($m) {
                    $statusStr = strtolower($m->status ?? '');
                    return in_array($statusStr, ['terlaksana', 'selesai', 'sudah']);
                })->count();
                $progressProker = $programs->filter(function ($m) {
                    $statusStr = strtolower($m->status ?? '');
                    return in_array($statusStr, ['sedang berjalan', 'berjalan', 'proses']);
                })->count();

                $customPercentage = $totalProker > 0
                    ? min(100, (int) round((($doneProker + ($progressProker * 0.5)) / $totalProker) * 100))
                    : 0;

                if ($programs->isNotEmpty()) {
                    $tasks = $programs->map(function ($m) {
                        $statusStr = strtolower($m->status ?? '');
                        $isDone = in_array($statusStr, ['terlaksana', 'selesai', 'sudah']);
                        $isProgress = in_array($statusStr, ['sedang berjalan', 'berjalan', 'proses']);
                        $pct = $isDone ? 100 : ($isProgress ? 50 : 0);

                        return (object) [
                            'id' => 'dynamic_bk_' . $m->id,
                            'name' => $m->judul_program ?? ($m->nama_program ?? 'Program Kerja BK'),
                            'status' => $isDone ? 'selesai' : 'belum',
                            'code' => 'BK',
                            'assigned_role' => 'BK',
                            'is_sop_merah' => false,
                            'desc' => 'Program Kerja BK (Bobot 100%) | Status: ' . ($m->status ?: 'Rencana') . ' | Bidang: ' . ($m->bidang_layanan ?? 'Umum'),
                            'url' => self::resolveUrlForRoute('bk-work-programs'),
                            'percentage' => $pct,
                        ];
                    })->all();
                } else {
                    $tasks = [];
                }
                break;

            default:
                $tasks = self::mapStaticTasks($pillar->tasks ?? collect(), 'KS', '#');
                break;
        }

        return [
            'tasks' => $tasks,
            'custom_percentage' => $customPercentage,
        ];
    }

    /**
     * Map koleksi tugas statis dari database menjadi format konsisten.
     */
    protected static function mapStaticTasks(Collection $staticTasks, string $defaultRole, string $routeKey): array
    {
        if ($staticTasks->isEmpty()) {
            return [];
        }

        $url = self::resolveUrlForRoute($routeKey);

        return $staticTasks->map(function ($t) use ($defaultRole, $url) {
            return (object) [
                'id' => $t->id,
                'name' => $t->name,
                'status' => $t->status,
                'code' => $t->code ?: 'SOP',
                'assigned_role' => $t->assigned_role ?: $defaultRole,
                'is_sop_merah' => (bool) $t->is_sop_merah,
                'desc' => $t->catatan ?: 'Tugas Standar SOP Yayasan & Sekolah',
                'url' => $url,
            ];
        })->all();
    }

    /**
     * Ambil URL halaman/resource secara aman (aman dari exception).
     */
    public static function resolveUrlForRoute(string $routeKey): string
    {
        return rescue(function () use ($routeKey) {
            return match ($routeKey) {
                'ketercapaian-profil-lulusan' => \App\Filament\Staff\Pages\KetercapaianProfilLulusan::getUrl(),
                'grades' => \App\Filament\Staff\Resources\GradeResource::getUrl('index'),
                'student-achievements' => \App\Filament\Staff\Resources\StudentAchievementResource::getUrl('index'),
                'teacher-profiles' => \App\Filament\Staff\Resources\TeacherProfileResource::getUrl('index'),
                'teacher-certificates' => \App\Filament\Staff\Resources\TeacherCertificateResource::getUrl('index'),
                'program-kurikulums' => \App\Filament\Staff\Resources\ProgramKurikulumResource::getUrl('index'),
                'rppms' => \App\Filament\Staff\Resources\RppmResource::getUrl('index'),
                'teaching-journals' => \App\Filament\Staff\Resources\TeachingJournalResource::getUrl('index'),
                'program-kesiswaans' => \App\Filament\Staff\Resources\ProgramKesiswaanResource::getUrl('index'),
                'daily-attendances' => \App\Filament\Staff\Resources\DailyAttendanceResource::getUrl('index'),
                'program-sarpras' => \App\Filament\Staff\Resources\ProgramSarprasResource::getUrl('index'),
                'program-humas' => \App\Filament\Staff\Resources\ProgramHumasResource::getUrl('index'),
                'news' => \App\Filament\Staff\Resources\NewsResource::getUrl('index'),
                'bk-work-programs' => \App\Filament\Staff\Resources\BkWorkProgramResource::getUrl('index'),
                'bk-reports' => \App\Filament\Staff\Resources\BkReportResource::getUrl('index'),
                'supervisi-guru' => \App\Filament\Staff\Resources\TeacherSupervisionResource::getUrl('index'),
                'students' => \App\Filament\Staff\Resources\StudentResource::getUrl('index'),
                default => '#',
            };
        }, '#');
    }

    /**
     * Dapatkan kode PIC per role user.
     */
    public static function getUserPicCodes(?User $user): array
    {
        if (!$user) {
            return ['KS'];
        }

        $codes = [];
        if ($user->hasRole('kepala_sekolah') || $user->hasRole('superadmin')) $codes[] = 'KS';
        if ($user->hasRole('waka_kurikulum')) $codes[] = 'WKr';
        if ($user->hasRole('waka_kesiswaan')) $codes[] = 'WKs';
        if ($user->hasRole('sarpras')) $codes[] = 'SP';
        if ($user->hasRole('humas')) $codes[] = 'Hm';
        if ($user->hasRole('bk')) $codes[] = 'BK';
        if ($user->hasRole('tata_usaha')) $codes[] = 'TU';

        return $codes;
    }

    /**
     * Dapatkan persentase ketercapaian global terintegrasi.
     * Dihitung dari rata-rata persentase pilar-pilar operasional sekolah (Pilar 2 s.d 9 yang berpersentase)
     * atau persentase komposit Pilar 1 (Bidang Manajemen).
     */
    public static function getOverallProgress(?int $institutionId = null, ?User $user = null): int
    {
        $pillars = self::getPillarsData($institutionId, $user);
        if (empty($pillars)) {
            return 0;
        }

        // Ambil pilar-pilar konstituen operasional (Pilar 2 sampai 9 yang berpersentase resmi)
        $constituentPillars = array_filter($pillars, function($p) {
            return in_array((int)($p['order'] ?? 0), [2, 3, 4, 5, 6, 8, 9]) 
                && !empty($p['has_percentage']) 
                && $p['percentage'] !== null;
        });

        if (!empty($constituentPillars)) {
            $totalPct = array_sum(array_column($constituentPillars, 'percentage'));
            return (int) round($totalPct / count($constituentPillars));
        }

        // Fallback ke Pilar 1 (Bidang Manajemen) jika ada
        $pilar1 = collect($pillars)->firstWhere('order', 1);
        if ($pilar1 && isset($pilar1['percentage'])) {
            return (int) $pilar1['percentage'];
        }

        return 0;
    }

    /**
     * Filter query berdasarkan lembaga secara aman (kolom institution_id atau relasi user).
     */
    protected static function filterByInstitution($query, int $institutionId, string $table)
    {
        if (Schema::hasColumn($table, 'institution_id')) {
            return $query->where($table . '.institution_id', $institutionId);
        }

        if (Schema::hasColumn($table, 'user_id')) {
            return $query->whereHas('user', function ($q) use ($institutionId) {
                $q->where('institution_id', $institutionId);
            });
        }

        return $query;
    }

    /**
     * Koleksi fallback jika database tabel master pilar belum terisi.
     */
    protected static function getDefaultPillarsCollection(): Collection
    {
        $definitions = [
            1 => 'Bidang Manajemen',
            2 => 'Mutu Lulusan',
            3 => 'Bidang Kurikulum dan Pembelajaran',
            4 => 'PTK (Pendidik dan Tenaga Kependidikan)',
            5 => 'Kesiswaan',
            6 => 'Sarpras (Sarana Prasarana)',
            7 => 'Keuangan',
            8 => 'Kehumasan',
            9 => 'Layanan Khusus Sekolah',
        ];

        return collect($definitions)->map(function ($name, $order) {
            $p = new SchoolPillar();
            $p->id = $order;
            $p->order = $order;
            $p->name = $name;
            $p->setRelation('tasks', collect());
            return $p;
        });
    }
}

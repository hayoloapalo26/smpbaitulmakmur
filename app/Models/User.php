<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name', 'email', 'password', 'avatar_url', 'username', 'is_active', 'institution_id', 'has_account',
    'nuptk', 'no_induk_yayasan', 'gender', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'no_hp',
    'satminkal', 'jenjang_pendidikan', 'jurusan_pendidikan', 'universitas', 'tanggal_masuk',
    'jabatan', 'status_kepegawaian', 'no_sk_gty', 'no_ukg', 'id_finger', 'fingerspot_pin'
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles {
        syncRoles as traitSyncRoles;
        assignRole as traitAssignRole;
    }

    public const ROLE_GURU_QURAN_YANBUA = 'guru_quran_yanbua';
    public const ROLE_GURU_QURAN_TAHSIN = 'guru_quran_tahsin';
    public const ROLE_GURU_QURAN_TAHFIDZ_DASAR = 'guru_quran_tahfidz_dasar';
    public const ROLE_GURU_QURAN_TAHFIDZ_LANJUTAN = 'guru_quran_tahfidz_lanjutan';

    public const QURAN_TEACHER_ROLES = [
        'guru_alquran',
        'guru_quran_yanbua',
        'guru_quran_tahsin',
        'guru_quran_tahfidz_dasar',
        'guru_quran_tahfidz_lanjutan',
        'guru_yanbua',
        'guru_tahsin',
        'guru_tahfidz',
    ];

    public static function getQuranTeacherRoleLabels(): array
    {
        return [
            'guru_alquran' => 'Guru Al-Qur\'an',
            'guru_quran_yanbua' => 'Guru Al-Qur\'an Yanbu\'a',
            'guru_quran_tahsin' => 'Guru Al-Qur\'an Tahsin',
            'guru_quran_tahfidz_dasar' => 'Guru Al-Qur\'an Tahfidz Dasar',
            'guru_quran_tahfidz_lanjutan' => 'Guru Al-Qur\'an Tahfidz Lanjutan',
        ];
    }

    public static function getRoleDisplayName(string $role): string
    {
        return match ($role) {
            'superadmin' => '⚡ Superadmin',
            'kepala_sekolah' => '🎓 Kepala Sekolah',
            'waka_kurikulum' => '📋 Waka Kurikulum',
            'waka_kesiswaan' => '🎯 Waka Kesiswaan',
            'guru_mapel' => '📘 Guru Mata Pelajaran',
            'wali_kelas' => '👨‍🏫 Wali Kelas',
            'guru_kelas' => '👩‍🏫 Guru Kelas',
            'koordinator_madin' => '🕌 Koordinator Madin & Al-Qur\'an',
            'guru_alquran' => '🕋 Guru Al-Qur\'an (Umum)',
            'guru_quran_yanbua' => '📖 Guru Al-Qur\'an: Yanbu\'a',
            'guru_quran_tahsin' => '⭐ Guru Al-Qur\'an: Tahsin',
            'guru_quran_tahfidz_dasar' => '🌱 Guru Al-Qur\'an: Tahfidz Dasar (Juz 30)',
            'guru_quran_tahfidz_lanjutan' => '🌳 Guru Al-Qur\'an: Tahfidz Lanjutan (Juz 1-29)',
            'guru_piket' => '📌 Guru Piket',
            'tim_pengembang_penjamin_mutu_yayasan' => '🔍 Tim Pengembang & Penjamin Mutu Yayasan',
            'pengembang_penjamin_mutu' => '🔍 Pengembang & Penjamin Mutu',
            'tata_usaha' => '📁 Tata Usaha',
            'sarpras' => '🏢 Sarana Prasarana',
            'humas' => '🤝 Hubungan Masyarakat',
            'bk' => '💬 Bimbingan Konseling',
            'pembina_osis' => '⭐ Pembina OSIS',
            'guru_ekstrakurikuler' => '🏸 Guru Ekstrakurikuler',
            'orang_tua' => '👨‍👩‍👧 Orang Tua Siswa',
            'siswa' => '🎒 Siswa',
            default => ucwords(str_replace('_', ' ', $role)),
        };
    }

    public function assignRole(...$roles)
    {
        $flattened = collect($roles)->flatten()->all();
        $converted = [];
        foreach ($flattened as $r) {
            if (is_numeric($r)) {
                $name = \Spatie\Permission\Models\Role::find($r)?->name;
                if ($name) $converted[] = $name;
            } elseif (is_string($r)) {
                $converted[] = $r;
            } elseif ($r instanceof \Spatie\Permission\Models\Role) {
                $converted[] = $r->name;
            }
        }

        $specialists = [
            self::ROLE_GURU_QURAN_YANBUA,
            self::ROLE_GURU_QURAN_TAHSIN,
            self::ROLE_GURU_QURAN_TAHFIDZ_DASAR,
            self::ROLE_GURU_QURAN_TAHFIDZ_LANJUTAN,
        ];

        // Jika salah satu dari 4 role spesialis Al-Qur'an ditambahkan, pastikan guru_alquran terpasang
        if (!empty(array_intersect($converted, $specialists)) && !in_array('guru_alquran', $converted)) {
            $converted[] = 'guru_alquran';
        }

        return $this->traitAssignRole($converted);
    }

    public function syncRoles(...$roles)
    {
        $flattened = collect($roles)->flatten()->all();
        $converted = [];
        foreach ($flattened as $r) {
            if (is_numeric($r)) {
                $name = \Spatie\Permission\Models\Role::find($r)?->name;
                if ($name) $converted[] = $name;
            } elseif (is_string($r)) {
                $converted[] = $r;
            } elseif ($r instanceof \Spatie\Permission\Models\Role) {
                $converted[] = $r->name;
            }
        }

        $specialists = [
            self::ROLE_GURU_QURAN_YANBUA,
            self::ROLE_GURU_QURAN_TAHSIN,
            self::ROLE_GURU_QURAN_TAHFIDZ_DASAR,
            self::ROLE_GURU_QURAN_TAHFIDZ_LANJUTAN,
        ];

        // Jika salah satu dari 4 role spesialis Al-Qur'an disertakan, otomatis integrasikan dengan role guru_alquran
        if (!empty(array_intersect($converted, $specialists)) && !in_array('guru_alquran', $converted)) {
            $converted[] = 'guru_alquran';
        }

        return $this->traitSyncRoles($converted);
    }

    public function isQuranTeacher(): bool
    {
        try {
            return $this->hasAnyRole(self::QURAN_TEACHER_ROLES);
        } catch (\Throwable $e) {
            return $this->roles->pluck('name')->intersect(self::QURAN_TEACHER_ROLES)->isNotEmpty();
        }
    }

    /**
     * Cek apakah nama mata pelajaran / jabatan termasuk rumpun Al-Qur'an murni.
     */
    public static function isQuranSubjectName(?string $name): bool
    {
        if (empty($name)) {
            return false;
        }

        $lower = strtolower($name);

        return str_contains($lower, 'qur')
            || str_contains($lower, 'tahfidz')
            || str_contains($lower, 'tahsin')
            || str_contains($lower, 'yanbu')
            || str_contains($lower, 'mengaji')
            || str_contains($lower, 'tilawati')
            || str_contains($lower, 'qiroati')
            || str_contains($lower, 'btq')
            || str_contains($lower, 'bta');
    }

    /**
     * Menentukan apakah user merupakan guru pengampu mata pelajaran (akademik).
     * Termasuk guru dengan role guru_mapel, guru_kelas, guru_pai, guru, pendidik,
     * wali_kelas, waka_kurikulum, kepala_sekolah, superadmin,
     * maupun guru yang memiliki penugasan mata pelajaran non-Al-Qur'an di
     * teacher_subject_classes atau schedules.
     */
    public function isSubjectTeacher(): bool
    {
        // 1. Cek role pengampu mapel akademik / pengelola kurikulum
        $academicRoles = [
            'guru_mapel',
            'guru_kelas',
            'guru_pai',
            'wali_kelas',
            'waka_kurikulum',
            'kepala_sekolah',
            'superadmin',
        ];
        if (!$this->isQuranTeacher()) {
            $academicRoles[] = 'guru';
            $academicRoles[] = 'pendidik';
        }
        if ($this->hasAnyRole($academicRoles)) {
            return true;
        }

        // 2. Cek apakah memiliki penugasan mata pelajaran umum (non-Al-Qur'an) pada TeacherSubjectClass
        try {
            $tscs = $this->teacherSubjectClasses()->withoutGlobalScopes()->with('subject')->get();
            foreach ($tscs as $tsc) {
                if (!self::isQuranSubjectName($tsc->subject?->name)) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel atau relasi belum siap
        }

        // 3. Cek apakah memiliki jadwal pelajaran umum (bukan Jam Mengaji -1/0 & bukan mapel Al-Qur'an) pada Schedule
        try {
            $schedules = $this->schedules()->withoutGlobalScopes()->with('subject')->get();
            foreach ($schedules as $sched) {
                $isJamMengaji = in_array((int) $sched->jam_ke, [-1, 0], true);
                if (!$isJamMengaji && !self::isQuranSubjectName($sched->subject?->name)) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel atau relasi belum siap
        }

        // 4. Cek jabatan hanya untuk non-Guru Al-Qur'an (agar Guru Al-Qur'an berjabatan "Guru"/"Guru Mengaji" tidak dianggap guru mapel)
        if (!$this->isQuranTeacher()) {
            $jabatan = strtolower($this->jabatan ?? '');
            if (str_contains($jabatan, 'guru') && !self::isQuranSubjectName($jabatan)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menentukan apakah user merupakan Guru Al-Qur'an MURNI (hanya mengajar Al-Qur'an
     * dan sama sekali tidak mengampu mata pelajaran sekolah/akademik apapun).
     */
    public function isPureQuranTeacher(): bool
    {
        if (!$this->isQuranTeacher()) {
            return false;
        }

        // Jika dia adalah guru Quran tetapi juga mengampu mapel (seperti Guru PAI), dia BUKAN pure Quran teacher
        return !$this->isSubjectTeacher();
    }

    public function isPembinaOsis(): bool
    {
        return $this->hasRole('pembina_osis');
    }

    public function isGuruEkstrakurikuler(): bool
    {
        return $this->hasRole('guru_ekstrakurikuler');
    }

    public function hasRoleSafely(string $role): bool
    {
        try {
            if ($this->relationLoaded('roles')) {
                return $this->roles->contains('name', $role);
            }
            return $this->hasRole($role);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function getQuranSpecializationLabel(): ?string
    {
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_YANBUA) || $this->hasRoleSafely('guru_yanbua')) return 'Yanbu\'a';
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_TAHSIN) || $this->hasRoleSafely('guru_tahsin')) return 'Tahsin';
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_TAHFIDZ_DASAR) || $this->hasRoleSafely('guru_tahfidz_dasar')) return 'Tahfidz Dasar';
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_TAHFIDZ_LANJUTAN) || $this->hasRoleSafely('guru_tahfidz_lanjutan')) return 'Tahfidz Lanjutan';
        if ($this->hasRoleSafely('guru_tahfidz')) return 'Tahfidz';

        if ($this->hasRoleSafely('guru_alquran')) {
            $jabatan = strtolower($this->jabatan ?? '');
            if (str_contains($jabatan, 'yanbua')) return 'Yanbu\'a';
            if (str_contains($jabatan, 'tahsin')) return 'Tahsin';
            if (str_contains($jabatan, 'dasar')) return 'Tahfidz Dasar';
            if (str_contains($jabatan, 'lanjutan')) return 'Tahfidz Lanjutan';

            // Cek subject yang diampu pada TeacherSubjectClass jika ada
            if ($this->relationLoaded('teacherSubjectClasses') || $this->exists) {
                $subjectNames = $this->teacherSubjectClasses()->with('subject')->get()->pluck('subject.name')->filter()->map(fn ($s) => strtolower($s))->toArray();
                foreach ($subjectNames as $sn) {
                    if (str_contains($sn, 'yanbua')) return 'Yanbu\'a';
                    if (str_contains($sn, 'tahsin')) return 'Tahsin';
                    if (str_contains($sn, 'dasar')) return 'Tahfidz Dasar';
                    if (str_contains($sn, 'lanjutan')) return 'Tahfidz Lanjutan';
                }
            }

            return 'Al-Qur\'an';
        }
        return null;
    }

    public function getQuranSpecializationKey(): ?string
    {
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_YANBUA) || $this->hasRoleSafely('guru_yanbua')) return 'yanbua';
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_TAHSIN) || $this->hasRoleSafely('guru_tahsin')) return 'tahsin';
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_TAHFIDZ_DASAR) || $this->hasRoleSafely('guru_tahfidz_dasar')) return 'tahfidz_dasar';
        if ($this->hasRoleSafely(self::ROLE_GURU_QURAN_TAHFIDZ_LANJUTAN) || $this->hasRoleSafely('guru_tahfidz_lanjutan')) return 'tahfidz_lanjutan';
        if ($this->hasRoleSafely('guru_tahfidz')) return 'tahfidz';

        if ($this->hasRoleSafely('guru_alquran')) {
            $label = $this->getQuranSpecializationLabel();
            return match ($label) {
                'Yanbu\'a' => 'yanbua',
                'Tahsin' => 'tahsin',
                'Tahfidz Dasar' => 'tahfidz_dasar',
                'Tahfidz Lanjutan' => 'tahfidz_lanjutan',
                default => null,
            };
        }
        return null;
    }

    public function institution()
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function institutions()
    {
        return $this->belongsToMany(Institution::class, 'institution_user')->withTimestamps();
    }

    public function getInstitutionIdsAttribute(): array
    {
        $ids = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('institution_user')) {
                if ($this->relationLoaded('institutions')) {
                    $ids = $this->institutions->pluck('id')->toArray();
                } else {
                    $ids = $this->institutions()->pluck('institutions.id')->toArray();
                }
            }
        } catch (\Throwable $e) {}

        if ($this->institution_id && !in_array($this->institution_id, $ids)) {
            $ids[] = $this->institution_id;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    public function belongsToInstitution($institutionId): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }
        return in_array($institutionId, $this->institution_ids);
    }

    public function syncInstitutions(array $institutionIds): void
    {
        $this->institutions()->sync($institutionIds);
        if (!empty($institutionIds) && (!in_array($this->institution_id, $institutionIds) || empty($this->institution_id))) {
            $this->update(['institution_id' => reset($institutionIds)]);
        }
    }

    public function classroomsAsWali()
    {
        return $this->hasMany(Classroom::class, 'wali_kelas_id')->where(function ($q) {
            $q->where('tipe', Classroom::TIPE_REGULER)->orWhereNull('tipe');
        });
    }

    public function quranClassesAsPengampu()
    {
        return $this->hasMany(Classroom::class, 'wali_kelas_id')->where('tipe', Classroom::TIPE_QURAN);
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar_url ? Storage::url($this->avatar_url) : null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Always return true to allow Filament to process the login.
        // The App\Http\Middleware\RedirectPortalUsers middleware will securely 
        // redirect the user to their correct panel based on roles and institution_id
        // immediately after login or on any page load.
        return true;
    }

    protected static function booted()
    {
        static::saving(function (User $user) {
            if (!empty($user->email) && !str_contains($user->email, '@placeholder.local') && !empty($user->username)) {
                $user->has_account = true;
            }

            $cleanUserPin = function ($val) {
                return ($val !== null && $val !== '') ? trim((string) $val) : null;
            };

            if ($user->isDirty('id_finger')) {
                $val = $cleanUserPin($user->id_finger);
                $user->id_finger = $val;
                $user->fingerspot_pin = $val;
            } elseif ($user->isDirty('fingerspot_pin')) {
                $val = $cleanUserPin($user->fingerspot_pin);
                $user->id_finger = $val;
                $user->fingerspot_pin = $val;
            } elseif (!empty($user->id_finger) && empty($user->fingerspot_pin)) {
                $val = $cleanUserPin($user->id_finger);
                $user->id_finger = $val;
                $user->fingerspot_pin = $val;
            } elseif (!empty($user->fingerspot_pin) && empty($user->id_finger)) {
                $val = $cleanUserPin($user->fingerspot_pin);
                $user->id_finger = $val;
                $user->fingerspot_pin = $val;
            }
        });

        static::saved(function (User $user) {
            if ($user->institution_id && \Illuminate\Support\Facades\Schema::hasTable('institution_user')) {
                try {
                    \Illuminate\Support\Facades\DB::table('institution_user')->updateOrInsert(
                        ['user_id' => $user->id, 'institution_id' => $user->institution_id],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                } catch (\Throwable $e) {}
            }
        });
    }

    public function getHasAccountAttribute($value): bool
    {
        if ($value) {
            return true;
        }

        if (!empty($this->email) && !str_contains($this->email, '@placeholder.local') && !empty($this->username)) {
            return true;
        }

        return false;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'has_account' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function santriQuran()
    {
        return $this->hasMany(Student::class, 'guru_quran_id');
    }

    public function quranAchievements()
    {
        return $this->hasMany(QuranAchievement::class, 'teacher_id');
    }

    public function readingQualityScores()
    {
        return $this->hasMany(ReadingQualityScore::class, 'teacher_id');
    }

    public function guardian()
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_guardians', 'user_id', 'student_id')
            ->withPivot('relation')
            ->withTimestamps();
    }

    public function getLinkedStudentsAttribute()
    {
        return Student::withoutGlobalScopes()
            ->whereIn('id', function ($q) {
                $q->select('student_id')
                  ->from('student_guardians')
                  ->where('user_id', $this->id)
                  ->when($this->guardian_id, fn ($sq) => $sq->orWhere('guardian_id', $this->guardian_id));
            })
            ->with('classroom')
            ->get();
    }

    public function ensureGuardianRecord(): Guardian
    {
        if ($this->guardian_id && ($guardian = Guardian::find($this->guardian_id))) {
            return $guardian;
        }

        $trimmedName = trim($this->name);
        $instId = $this->institution_id ?: 2;

        // Cek apakah Guardian dengan nama ini sudah ada di lembaga terkait
        $guardian = Guardian::where('institution_id', $instId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($trimmedName)])
            ->first();

        if (!$guardian) {
            $guardian = Guardian::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($trimmedName)])->first();
        }

        if (!$guardian) {
            $guardian = Guardian::create([
                'institution_id' => $instId,
                'name' => $trimmedName,
                'phone' => $this->phone ?? '-',
                'address' => '-',
            ]);
        }

        $this->updateQuietly(['guardian_id' => $guardian->id]);

        // Hubungkan semua student_guardians milik guardian ini dengan user_id ini
        StudentGuardian::where('guardian_id', $guardian->id)
            ->whereNull('user_id')
            ->update(['user_id' => $this->id]);

        return $guardian;
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'teacher_id');
    }

    public function teacherAttendances()
    {
        return $this->hasMany(TeacherAttendance::class, 'teacher_id');
    }

    public function substituteTeacherAttendances()
    {
        return $this->hasMany(TeacherAttendance::class, 'substitute_teacher_id');
    }

    public function teacherSubjectClasses()
    {
        return $this->hasMany(TeacherSubjectClass::class, 'teacher_id');
    }

    public function teachingSubjects()
    {
        return $this->belongsToMany(Subject::class, 'teacher_subject_classes', 'teacher_id', 'subject_id')->distinct();
    }

    /**
     * Cek apakah user mengampu mata pelajaran tertentu (berdasarkan TeacherSubjectClass atau Schedule).
     */
    public function teachesSubject(int $subjectId, ?int $classroomId = null): bool
    {
        $tscQuery = $this->teacherSubjectClasses()->where('subject_id', $subjectId);
        $schQuery = $this->schedules()->where('subject_id', $subjectId);

        if ($classroomId) {
            $tscQuery->where('classroom_id', $classroomId);
            $schQuery->where('classroom_id', $classroomId);
        }

        return $tscQuery->exists() || $schQuery->exists();
    }

    /**
     * Dapatkan daftar ID mata pelajaran yang diampu oleh user ini.
     */
    public function getTeachedSubjectIds(): array
    {
        $tscIds = $this->teacherSubjectClasses()->withoutGlobalScopes()->pluck('subject_id')->toArray();
        $schIds = $this->schedules()->withoutGlobalScopes()->pluck('subject_id')->toArray();

        return array_values(array_unique(array_filter(array_merge($tscIds, $schIds))));
    }

    public function certificates()
    {
        return $this->hasMany(TeacherCertificate::class, 'teacher_id');
    }

    /**
     * Memastikan user akun khusus "Guru Piket" tersedia di sistem secara terisolasi.
     */
    public static function ensureGuruPiketUser(?int $institutionId = 2): ?self
    {
        try {
            // 1. Cek akun khusus yang murni hanya untuk piket (bukan akun waka atau guru riil)
            $user = static::withoutGlobalScopes()
                ->where(function ($q) {
                    $q->where('username', 'gurupiket')
                      ->orWhere('email', 'gurupiket@smp.com');
                })
                ->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['waka_kurikulum', 'kepala_sekolah', 'superadmin']))
                ->first();

            // 2. Jika belum ada, buat user virtual khusus "Guru Piket" (jangan pernah rename guru asli)
            if (!$user) {
                $instId = $institutionId;
                if ($instId && !\App\Models\Institution::where('id', $instId)->exists()) {
                    $instId = \App\Models\Institution::first()?->id;
                }

                $user = static::withoutGlobalScopes()->create([
                    'name' => 'Guru Piket',
                    'username' => 'gurupiket',
                    'email' => 'gurupiket@smp.com',
                    'password' => \Illuminate\Support\Facades\Hash::make('password123'),
                    'institution_id' => $instId,
                    'is_active' => true,
                ]);
            }

            // 3. Pastikan role guru_piket terpasang
            if ($user && method_exists($user, 'hasRole') && !$user->hasRole('guru_piket')) {
                $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'guru_piket', 'guard_name' => 'web']);
                $user->assignRole($role);
            }

            return $user;
        } catch (\Throwable $e) {
            return static::withoutGlobalScopes()
                ->where('username', 'gurupiket')
                ->orWhere('name', 'Guru Piket')
                ->first();
        }
    }

    /**
     * Cek apakah user bertugas sebagai guru piket pada tanggal tertentu (default: hari ini).
     */
    public function isPiketOnDate($date = null): bool
    {
        $targetDate = $date ? \Carbon\Carbon::parse($date)->toDateString() : \Carbon\Carbon::today()->toDateString();
        $targetDay = Schedule::getIndonesianDayName($targetDate);

        // 1. Cek apakah ada permohonan tukar piket yang disetujui (Approved Duty Swap):
        // 1a. Jika user ini adalah pengganti (substitute_teacher_id) pada original_date -> MAKA HARI INI DIA BERTUGAS PIKET
        $isSubstituteToday = DutySwapRequest::where('substitute_teacher_id', $this->id)
            ->where('status', 'disetujui')
            ->whereDate('original_date', $targetDate)
            ->exists();
        if ($isSubstituteToday) {
            return true;
        }

        // 1b. Jika user ini adalah pemohon (requester_id) yang bertugas menggantikan pada new_date -> MAKA HARI INI DIA BERTUGAS PIKET
        $isRequesterTakingShiftToday = DutySwapRequest::where('requester_id', $this->id)
            ->where('status', 'disetujui')
            ->whereDate('new_date', $targetDate)
            ->exists();
        if ($isRequesterTakingShiftToday) {
            return true;
        }

        // 1c. Jika user ini adalah pemohon (requester_id) yang jadwal piketnya di original_date sudah disetujui ditukar ke guru lain -> TIDAK PIKET
        $isSwappedOutToday = DutySwapRequest::where('requester_id', $this->id)
            ->where('status', 'disetujui')
            ->whereDate('original_date', $targetDate)
            ->exists();
        if ($isSwappedOutToday) {
            return false;
        }

        // 1d. Jika user ini adalah pengganti (substitute_teacher_id) yang jadwalnya di new_date sudah disetujui ditukar ke pemohon -> TIDAK PIKET
        $isSubSwappedOutToday = DutySwapRequest::where('substitute_teacher_id', $this->id)
            ->where('status', 'disetujui')
            ->whereDate('new_date', $targetDate)
            ->exists();
        if ($isSubSwappedOutToday) {
            return false;
        }

        // 2. Cek apakah user memiliki entri jadwal di DutySchedule
        $hasAnyDuty = \App\Models\DutySchedule::where('teacher_id', $this->id)->exists();
        if ($hasAnyDuty) {
            // Jika user memiliki jadwal piket di sistem, HANYA aktif jika hari/tanggal cocok dengan hari H
            return \App\Models\DutySchedule::where('teacher_id', $this->id)
                ->where(function ($q) use ($targetDate, $targetDay) {
                    $q->where('hari', $targetDay)
                      ->orWhereDate('tanggal', $targetDate);
                })
                ->exists();
        }

        // 3. Fallback: Akun murni piket tanpa jabatan struktural/mapel yang belum dijadwalkan
        if (method_exists($this, 'hasRole') && $this->hasRole('guru_piket') && !$this->hasAnyRole(array_merge([
            'waka_kurikulum', 'waka_kesiswaan', 'kepala_sekolah', 'guru_mapel', 'wali_kelas', 'guru_kelas', 'pembina_osis', 'superadmin'
        ], self::QURAN_TEACHER_ROLES))) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah user bertugas sebagai guru piket hari ini.
     */
    public function isPiketToday(): bool
    {
        return $this->isPiketOnDate();
    }

    /**
     * Scope query guru riil terisolasi ketat per lembaga (SD vs SMP)
     */
    public static function getTeachersQuery(?int $institutionId = null)
    {
        $instId = $institutionId ?? Institution::getActiveInstitutionId();

        $query = static::withoutGlobalScopes()
            ->where(function ($q) {
                $q->whereHas('roles', fn ($r) => $r->whereIn('name', array_merge([
                    'guru_mapel',
                    'guru_alquran',
                    'wali_kelas',
                    'guru_kelas',
                    'waka_kurikulum',
                    'guru',
                ], static::QURAN_TEACHER_ROLES)))
                ->orWhereHas('schedules');
            })
            ->where('institution_id', $instId)
            ->where('name', 'not like', '%piket%')
            ->where(fn ($q) => $q->whereNull('username')->orWhere('username', 'not like', '%piket%'))
            ->where('email', 'not like', '%piket%')
            ->where('email', 'not like', '%@smp.com')
            ->whereNotIn('id', [1, 2, 3, 25, 30, 31, 32]);

        if ($instId === 2) {
            $query->where('name', 'not like', '%SD Islam%')
                  ->where('name', 'not like', '%SD Baitul%')
                  ->where('name', 'not like', '% SD %')
                  ->where('name', 'not like', '% SD%')
                  ->where('name', 'not like', 'SD %')
                  ->where('name', 'not like', '%(SD)%')
                  ->where('name', 'not like', '%- SD%')
                  ->where('name', 'not like', '%Sekolah Dasar%')
                  ->where('email', 'not like', '%_sd@%')
                  ->where('email', 'not like', '%@sd%')
                  ->where('email', 'not like', '%sd.baitulmakmur%')
                  ->where('username', 'not like', '%_sd%')
                  ->where('username', 'not like', 'sd_%');
        } elseif ($instId === 4) {
            $query->where('name', 'not like', '%SMP Islam%')
                  ->where('name', 'not like', '% SMP%')
                  ->where('name', 'not like', '%Sekolah Menengah Pertama%')
                  ->where('email', 'not like', '%_smp@%')
                  ->where('email', 'not like', '%@smp%')
                  ->where('username', 'not like', '%_smp%')
                  ->where('username', 'not like', 'smp_%');
        }

        return $query;
    }

    /**
     * Mendapatkan daftar opsi Guru Pengganti (Inval) dengan 'Guru Piket' selalu di posisi teratas.
     * Hanya opsi tunggal 'Guru Piket' (tanpa nama guru) agar tidak terhitung jam inval.
     * Guru pengganti lainnya adalah daftar guru asli yang akan mendapatkan jam inval sesuai JP.
     *
     * @param int|null $excludedTeacherId ID guru yang sedang izin (agar tidak memilih dirinya sendiri)
     * @param User|null $currentUser User yang sedang login untuk filter institusi
     * @return array<int, string>
     */
    public static function getSubstituteTeacherOptions(?int $excludedTeacherId = null, ?self $currentUser = null): array
    {
        $user = $currentUser ?: \Illuminate\Support\Facades\Auth::user();
        $instId = $user?->institution_id ?: Institution::getActiveInstitutionId();
        if ($instId == 1) {
            $instId = 2;
        }
        $piketUser = static::ensureGuruPiketUser($instId);
        $piketId = $piketUser?->id;

        $query = static::getTeachersQuery($instId);

        if ($piketId) {
            $query->where('id', '!=', $piketId);
        }

        if ($excludedTeacherId) {
            $query->where('id', '!=', $excludedTeacherId);
        }

        $teachers = $query->orderBy('name')->get();

        $options = [];

        // 1. Opsi GURU PIKET selalu berada paling atas (Hanya 'Guru Piket', tanpa nama guru)
        if ($piketId && $piketId != $excludedTeacherId) {
            $options[$piketId] = 'Guru Piket';
        }

        // 2. Daftar guru-guru pengganti (riil) yang mendapatkan jam inval sesuai JP
        foreach ($teachers as $t) {
            if ($piketId && $t->id == $piketId) {
                continue;
            }
            $options[$t->id] = $t->name;
        }

        return $options;
    }

    public function teacherObservations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\TeacherObservation::class, 'teacher_id');
    }

    public function conductedObservations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\TeacherObservation::class, 'observer_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AspekKonseliResponse extends Model
{
    use \App\Models\Traits\BelongsToInstitution;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'submitted_at'           => 'datetime',
            'jawaban_pribadi'        => 'array',
            'jawaban_sosial'         => 'array',
            'jawaban_belajar'        => 'array',
            'jawaban_karier'         => 'array',
            'jawaban_karakter'       => 'array',
            'jawaban_tahsin_tahfidz' => 'array',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function getTotalScoreAttribute(): int
    {
        $total = 0;
        foreach (array_keys(self::getCategories()) as $field) {
            $total += count($this->$field ?? []);
        }
        return $total;
    }

    public function getScoreForCategory(string $field): int
    {
        return count($this->$field ?? []);
    }

    /**
     * Daftar 6 bidang Aspek Konseling (C. Aspek Konseli) beserta seluruh item pertanyaan.
     */
    public static function getCategories(): array
    {
        return [
            'jawaban_pribadi' => [
                'label' => '1. Bidang Pribadi',
                'short' => 'Pribadi',
                'questions' => [
                    1  => 'Tidak percaya diri',
                    2  => 'Sulit mengendalikan emosi',
                    3  => 'Cemas berlebihan',
                    4  => 'Tidak puas dengan penampilan fisik',
                    5  => 'Malas dan kehilangan semangat',
                    6  => 'Memiliki kebiasaan buruk',
                    7  => 'Kurang menjaga kesehatan',
                    8  => 'Merasa tertekan atau stress',
                    9  => 'Sulit menerima kekurangan diri',
                    10 => 'Merasa kesepian',
                    11 => 'Kecanduan gadget atau game online',
                    12 => 'Kurang memiliki tujuan hidup',
                    13 => 'Mengalami gangguan fisik akibat stress',
                    14 => 'Mudah menyerah',
                    15 => 'Memiliki rasa bersalah yang mendalam',
                    16 => 'Merasa tidak berguna',
                    17 => 'Takut menghadapi perubahan fisik pada masa pubertas',
                    18 => 'Mengalami mimpi buruk atau insomnia',
                    19 => 'Memiliki ketakutan yang tidak wajar',
                    20 => 'Ragu dalam mengambil keputusan',
                    21 => 'Kurang bebas berekspresi',
                    22 => 'Merasa hampa dan kehilangan makna hidup',
                    23 => 'Bersikap sangat pendiam',
                    24 => 'Merasa iri atau dengki terhadap teman',
                    25 => 'Sulit bersikap jujur',
                    26 => 'Memiliki ketergantungan yang tidak sehat',
                    27 => 'Merasa lelah secara fisik maupun mental',
                    28 => 'Tidak menikmati hobi atau kegiatan favorit',
                    29 => 'Bersikap pesimis atau negatif terhadap masa depan',
                    30 => 'Butuh bimbingan untuk mengembangkan potensi diri',
                ],
            ],
            'jawaban_sosial' => [
                'label' => '2. Bidang Sosial',
                'short' => 'Sosial',
                'questions' => [
                    31 => 'Susah menyesuaikan lingkungan baru',
                    32 => 'Dijauhi atau dikucilkan oleh teman',
                    33 => 'Mengalami bullying (fisik, verbal, atau cyberbullying)',
                    34 => 'Sering bertengkar dengan orang tua atau keluarga',
                    35 => 'Kurang mendapat perhatian',
                    36 => 'Takut atau canggung bicara dengan guru atau orang lebih tua',
                    37 => 'Sulit menolak ajakan buruk dari teman',
                    38 => 'Merasa tersisih dalam pergaulan atau kelompok teman',
                    39 => 'Mudah terpengaruh perilaku negatif teman sebaya',
                    40 => 'Canggung berinteraksi dengan lawan jenis',
                    41 => 'Jarang menceritakan masalah ke keluarga',
                    42 => 'Sulit memaafkan kesalahan orang lain',
                    43 => 'Merasa disalahkan sepihak oleh orang tua atau guru',
                    44 => 'Sedikit teman sejati yang bisa dipercaya',
                    45 => 'Sering dibully verbal oleh teman',
                    46 => 'Rumah tegang, tidak harmonis',
                    47 => 'Sulit adaptasi aturan sosial',
                    48 => 'Iri pada keharmonisan keluarga teman',
                    49 => 'Sering berbohong kepada orang tua',
                    50 => 'Canggung saat berada di keramaian',
                    51 => 'Sering bertengkar dengan saudara',
                    52 => 'Guru pilih kasih di kelas',
                    53 => 'Sulit kerja sama kelompok',
                    54 => 'Dikendalikan orang tua berlebihan',
                    55 => 'Malu dengan kondisi sosial ekonomi keluarga',
                    56 => 'Mudah tersinggung candaan teman',
                    57 => 'Kurang aktif ekstra karena takut sosial',
                    58 => 'Sulit mencairkan suasana dengan orang baru',
                    59 => 'Menjadi korban fitnah atau gossip teman',
                    60 => 'Butuh bantuan perbaiki hubungan yang renggang',
                ],
            ],
            'jawaban_belajar' => [
                'label' => '3. Belajar',
                'short' => 'Belajar',
                'questions' => [
                    61 => 'Susah konsentrasi atau mudah terdistraksi oleh HP',
                    62 => 'Tidak punya jadwal belajar yang teratur',
                    63 => 'Sulit memahami pelajaran Matematika atau IPA',
                    64 => 'Nilai tidak sesuai harapan atau target',
                    65 => 'Cemas, gugup, atau blank saat ujian',
                    66 => 'Sering menunda pengerjaan tugas sekolah',
                    67 => 'Kekurangan buku atau fasilitas atau tempat belajar',
                    68 => 'Cepat bosan atau mengantuk saat belajar di kelas',
                    69 => 'Malu atau ragu bertanya kepada guru',
                    70 => 'Catatan pelajaran tidak lengkap atau berantakan',
                    71 => 'Minat baca atau literasi dan belajar mandiri rendah',
                    72 => 'Keteteran menyelesaikan tugas kelompok',
                    73 => 'Mudah lupa dengan materi yang baru dipelajari',
                    74 => 'Terbebani banyak mata pelajaran dan tugas',
                    75 => 'Sering terlambat ke sekolah',
                    76 => 'Metode guru monoton dan membosankan',
                    77 => 'Kesulitan mengerjakan soal analitis',
                    78 => 'Tidak punya teman belajar kelompok yang serius',
                    79 => 'Lelah dan mengantuk karena begadang main gadget',
                    80 => 'Prestasi tidak ada kemajuan padahal sudah belajar',
                    81 => 'Tertekan oleh target nilai tinggi dari orang tua',
                    82 => 'Sulit mengatur waktu: belajar, bantu orang tua, dan bermain',
                    83 => 'Sering menyontek jawaban tugas dari teman',
                    84 => 'Kurang menguasai teknik mencatat dan merangkum',
                    85 => 'Panik saat ada kuis atau ulangan mendadak',
                    86 => 'Kemampuan Bahasa Inggris masih tertinggal',
                    87 => 'Kurang berminat memanfaatkan perpustakaan sekolah',
                    88 => 'Terganggu keributan teman saat belajar',
                    89 => 'Butuh bimbingan cara belajar yang efektif dan menyenangkan',
                ],
            ],
            'jawaban_karier' => [
                'label' => '4. Karier',
                'short' => 'Karier',
                'questions' => [
                    90  => 'Belum punya gambaran cita-cita',
                    91  => 'Bingung memilih SMA atau SMK',
                    92  => 'Minat dan bakat tidak didukung orang tua',
                    93  => 'Belum tahu potensi diri sendiri',
                    94  => 'Cemas pilihan sekolah menjadi beban',
                    95  => 'Kurang informasi tentang dunia kerja dan profesi',
                    96  => 'Pesimis, ragu bisa sukses di masa depan',
                    97  => 'Pilihan sekolah mengikuti orang tua atau teman',
                    98  => 'Malas mencari informasi tentang prospek kerja',
                    99  => 'Bingung mengembangkan hobi dan bakat',
                    100 => 'Kondisi ekonomi keluarga menghambat pendidikan',
                    101 => 'Belum memiliki keterampilan khusus',
                    102 => 'Sering berubah cita-cita',
                    103 => 'Jurusan SMK dan SMA membingungkan',
                    104 => 'Kurang motivasi karier dari keluarga',
                    105 => 'Takut salah pilih jalur pendidikan',
                    106 => 'Tidak tahu bakat menonjol pada diri',
                    107 => 'Terbebani ekspektasi keluarga',
                    108 => 'Kurang info beasiswa atau bantuan biaya pendidikan',
                    109 => 'Malas berbicara masa depan',
                    110 => 'Persaingan kerja atau sekolah lanjutan terasa berat',
                    111 => 'Belum pernah ikut tes minat bakat',
                    112 => 'Bingung membedakan hobi vs karier',
                    113 => 'Takut tidak diterima di sekolah atau perguruan tinggi impian',
                    114 => 'Kurang jiwa wirausaha atau mandiri secara finansial',
                    115 => 'Perencanaan masa depan terasa rumit dan membingungkan',
                    116 => 'Minder dengan prestasi akademik',
                    117 => 'Tidak punya role model (contoh) karier',
                    118 => 'Kurang informasi mengenai prospek pekerjaan masa kini dan masa depan',
                    119 => 'Butuh konseling karier dan asesmen minat bakat dari Guru BK',
                ],
            ],
            'jawaban_karakter' => [
                'label' => '5. Karakter Baitul Makmur',
                'short' => 'Karakter BM',
                'questions' => [
                    120 => 'Terbiasa mempelajari Al-Qur\'an',
                    121 => 'Menjalankan sholat wajib dan sunnah, puasa wajib dan sunnah',
                    122 => 'Sholat Dhuhur dan Ashar berjamaah',
                    123 => 'Sholat dhuha, ba\'diyah dan qobliyah',
                    124 => 'Sholat Jumat',
                    125 => 'Puasa Romadhon',
                    126 => 'Puasa Senin/Kamis minimal 1x dalam sebulan',
                    127 => 'Puasa Rajab 1 hari minimal di bulan Rajab',
                    128 => 'Bersedekah / beramal',
                    129 => 'Berjalan di belakang guru atau orang tua',
                    130 => 'Tidak mendahului guru atau orang tua',
                    131 => 'Tidak berlari-lari di hadapan guru/orang tua',
                    132 => 'Berhenti bila berpapasan dengan guru/orang lebih tua',
                    133 => 'Bersalaman cium tangan saat bertemu guru/orang tua',
                    134 => 'Menunduk / senyum ramah saat berpapasan dengan guru',
                    135 => 'Menghentikan kegiatan saat guru/orang lebih tua lewat',
                    136 => 'Menyimak dan tidak berbicara saat guru/orang tua berkata',
                    137 => 'Bertutur dengan bahasa "kromo inggil"',
                    138 => 'Memakai atribut sesuai nilai-nilai Islam',
                    139 => 'Bermurah senyum, sapa dan salam',
                    140 => 'Bertutur sapa khas karakter Baitul Makmur',
                    141 => 'Berperilaku sopan',
                    142 => 'Laki-laki berambut pendek tidak dicat, rapi dan bersih',
                    143 => 'Perempuan beratribut islami dan tidak mencolok',
                    144 => 'Peduli lingkungan sekolah bersih',
                    145 => 'Berada di area sekolah selama jam sekolah',
                    146 => 'Masuk sekolah 5-10 menit sebelum jam masuk kelas',
                    147 => 'Memanfaatkan waktu istirahat dengan efektif',
                    148 => 'Taat tata tertib sekolah',
                    149 => 'Melaksanakan tugas-tugasnya di sekolah',
                    150 => 'Saling menghargai perbedaan di sekolah',
                    151 => 'Saling menghormati satu sama lainnya',
                    152 => 'Tidak melakukan bullying di sekolah',
                ],
            ],
            'jawaban_tahsin_tahfidz' => [
                'label' => '6. Tahsin & Tahfidz',
                'short' => 'Tahsin & Tahfidz',
                'questions' => [
                    153 => '[Tahsin] Kelancaran membaca',
                    154 => '[Tahsin] Ketepatan tajwid',
                    155 => '[Tahsin] Mencapai jilid',
                    156 => '[Tahsin] Penilaian tahsin',
                    157 => '[Tahfidz] Kelancaran membaca',
                    158 => '[Tahfidz] Ketepatan tajwid',
                    159 => '[Tahfidz] Ketercapaian target hafalan',
                    160 => '[Tahfidz] Ujian tasmi\'',
                ],
            ],
        ];
    }
}

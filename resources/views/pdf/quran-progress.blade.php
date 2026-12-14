<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Progres Al-Qur’an</title>
    <style>
        @page { margin: 38px 42px 48px }
        body { font: 10pt/1.45 "DejaVu Sans", sans-serif; color: #27362f }
        header { border-top: 5px solid #eb792e; padding-top: 14px }
        .brand, .meta { font-size: 9pt; color: #576a61 }
        h1 { margin: 6px 0 14px; font-size: 23pt; color: #194f40 }
        .identity { padding: 12px 16px; background: #f0f6f2; border-left: 4px solid #34735e }
        .name { font-size: 15pt; font-weight: bold }
        h2 { font-size: 13pt; margin: 18px 0 8px; color: #194f40 }
        table { width: 100%; border-collapse: collapse; table-layout: fixed }
        th, td { text-align: left; vertical-align: top; padding: 7px; overflow-wrap: break-word }
        th { background: #235847; color: #fff; font-size: 9pt }
        td { border-bottom: 1px solid #d3ded8; font-size: 9pt }
        .note { background: #faf6ed; color: #494238 }
        .muted { color: #53665c; font-size: 8pt }
        footer { position: fixed; bottom: -29px; left: 0; right: 0; border-top: 1px solid #d3ded8; padding-top: 5px; color: #53665c; font-size: 8pt }
    </style>
</head>
<body>
    <footer>LPI Baitul Makmur &nbsp; · &nbsp; {{ $student->name }} &nbsp; · &nbsp; Dicetak {{ now()->timezone('Asia/Jakarta')->format('d/m/Y') }}</footer>
    <header>
        <div class="brand">LPI BAITUL MAKMUR</div>
        <h1>Laporan Progres Al-Qur’an</h1>
    </header>
    <div class="identity">
        <div class="name">{{ $student->name }}</div>
        <div>NIS {{ $student->nis ?: '—' }} &nbsp; · &nbsp; Kelas {{ $student->classroom?->name ?: '—' }}</div>
        @if($student->kelas_quran_label)<div>Program saat ini: {{ $student->kelas_quran_label }}</div>@endif
    </div>
    <h2>{{ $achievement === null ? 'Riwayat perkembangan' : 'Rincian penilaian' }}</h2>
    @if($records->isEmpty())
        <p>Belum ada penilaian Al-Qur’an yang tercatat untuk siswa ini.</p>
    @else
        <p class="meta">{{ $records->count() }} penilaian
            @if($records->first()->tanggal)
                &nbsp; · &nbsp; {{ $records->first()->tanggal->format('d/m/Y') }}
                @if($records->last()->tanggal?->ne($records->first()->tanggal)) sampai {{ $records->last()->tanggal->format('d/m/Y') }} @endif
            @endif
        </p>
        <table>
            <thead><tr><th style="width:21%">Tanggal / program</th><th style="width:27%">Ziyadah / bacaan</th><th style="width:27%">Murajaah</th><th>Penilaian</th></tr></thead>
            <tbody>
                @foreach($records as $record)
                    <tr>
                        <td><strong>{{ $record->tanggal?->format('d/m/Y') ?: '—' }}</strong><br>{{ $record->program_label }}</td>
                        <td>{{ !$record->surah && $record->jilid_halaman ? $record->jilid_halaman : str_replace('❌ ', '', $record->ziyadah_formatted) }}</td>
                        <td>{{ str_replace('❌ ', '', $record->murajaah_formatted) }}</td>
                        <td><strong>{{ $record->scale_score ?? '—' }}</strong> {{ $record->predikat }}<br><span class="muted">{{ $record->status_verifikasi }}</span></td>
                    </tr>
                    <tr><td colspan="4" class="note"><strong>Guru:</strong> {{ $record->teacher?->name ?: '—' }}
                        @if(filled($record->catatan))<br><strong>Catatan:</strong> {{ $record->catatan }}@endif
                    </td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>

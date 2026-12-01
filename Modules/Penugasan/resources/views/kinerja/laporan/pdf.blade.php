<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kinerja {{ $laporan->pegawai->nama }} {{ $laporan->labelPeriode() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        .meta { margin-bottom: 10px; color: #555; }
        .label { display: inline-block; padding: 1px 6px; border: 1px solid #999; border-radius: 3px; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #bbb; padding: 4px 6px; vertical-align: top; text-align: left; }
        th { background: #eee; width: 22%; }
        .judul { background: #dde6f3; font-weight: bold; }
        .pre { white-space: pre-line; }
    </style>
</head>
<body>
    <h1>{{ $laporan->modeKegiatan ? 'Laporan Kegiatan Bulanan' : 'Laporan Kinerja Bulanan' }} — {{ $laporan->labelPeriode() }}</h1>
    <div class="meta">
        Status: <span class="label">{{ $laporan->final() ? 'Final' : 'Draf' }}</span>
        @if (! $laporan->modeKegiatan && $laporan->isUjiCoba)
            <span class="label">Uji coba</span>
        @endif
        <br>
        Pegawai: {{ $laporan->pegawai->nama }} ({{ $laporan->pegawai->profile?->nomor_identitas }})
        @unless ($laporan->modeKegiatan)
            · Pejabat penilai: {{ $laporan->pejabatPenilai?->nama ?? '—' }}
        @endunless
    </div>

    @foreach ($laporan->rhk as $indeks => $rhk)
        @php $kolom = $teks['rhk'][$indeks]; @endphp
        <table>
            <tr><td colspan="2" class="judul">RHK {{ $rhk['nomor'] }} ({{ ucfirst($rhk['jenis']) }})</td></tr>
            <tr><th>RHK</th><td>{{ $kolom['rhk'] }}</td></tr>
            <tr><th>Rencana aksi</th><td class="pre">{{ $kolom['rencana_aksi'] ?: '—' }}</td></tr>
            <tr><th>Realisasi</th><td class="pre">{{ $kolom['realisasi'] ?: __('penugasan::kinerja.belum_ada_realisasi', [], 'id') }}</td></tr>
            <tr><th>Bukti dukung</th><td>{{ $kolom['bukti_dukung'] ?: '—' }}</td></tr>
            <tr><th>Umpan balik atasan</th><td class="pre">{{ $kolom['umpan_balik_atasan'] ?: '—' }}</td></tr>
        </table>
    @endforeach

    <table>
        <tr><td colspan="2" class="judul">{{ $laporan->modeKegiatan ? 'Kegiatan' : 'Tugas Lain-lain' }}</td></tr>
        <tr><th>Realisasi</th><td>{{ $teks['tugas_lain_lain']['realisasi'] ?: '—' }}</td></tr>
        <tr><th>Bukti dukung</th><td>{{ $teks['tugas_lain_lain']['bukti_dukung'] ?: '—' }}</td></tr>
    </table>

    @unless ($laporan->modeKegiatan)
        <table>
            <tr><td colspan="2" class="judul">Penutup</td></tr>
            <tr><th>Rating hasil kerja</th><td>{{ $teks['penutup']['rating_hasil_kerja'] ?: 'Belum ditetapkan' }}{{ $teks['penutup']['rekomendasi'] ? ' (rekomendasi sistem: '.$teks['penutup']['rekomendasi'].')' : '' }}</td></tr>
            <tr><th>Rating perilaku</th><td>{{ $teks['penutup']['rating_perilaku'] ?: 'Belum ditetapkan' }}</td></tr>
            <tr><th>Umpan balik perilaku</th><td class="pre">{{ $teks['penutup']['umpan_balik_perilaku'] ?: '—' }}</td></tr>
            <tr><th>Predikat</th><td>{{ $teks['penutup']['predikat'] ?: 'Belum ditetapkan' }}</td></tr>
        </table>
    @endunless
</body>
</html>

@extends('layouts.main')

@section('main')
    @php
        $labelPeriode = \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y');
        $warnaRating = ['di_bawah_ekspektasi' => 'danger', 'sesuai_ekspektasi' => 'primary', 'di_atas_ekspektasi' => 'success'];
    @endphp

    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>Penilaian Bawahan <x-penugasan::label-uji-coba class="fs-6 align-middle ms-1" /></h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Penilaian Bawahan</li>
                </ol>
            </nav>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <label class="small text-body-secondary" for="periode">Periode</label>
            <select class="form-select form-select-sm" id="periode" name="periode" onchange="this.form.submit()" style="width: 11rem">
                @foreach ($pilihanBulan as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($nilai === sprintf('%d-%02d', $tahun, $bulan))>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-outline-secondary" type="submit">Tampilkan</button></noscript>
        </form>
    </div>

    <section class="section">
        @if ($sebelumBerlaku)
            <div class="alert alert-info small">
                <i class="bi bi-info-circle me-1"></i>{{ $labelPeriode }} sebelum model penilaian baru berlaku
                ({{ config('penugasan.kinerja.berlaku_mulai') }}), sehingga rekap dan rekomendasi tidak dihitung.
            </div>
        @endif
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 mb-0 h-100">
                    <div class="card-body py-3">
                        <div class="fs-4 fw-semibold lh-1">{{ $ringkasan['ditetapkan'] }} / {{ $baris->count() }}</div>
                        <div class="small text-body-secondary">Sudah ditetapkan · {{ $labelPeriode }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card shadow-sm border-0 mb-0 h-100">
                    <div class="card-body py-3 small d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-check fs-4 text-primary"></i>
                        <div>
                            Tetapkan penilaian {{ $labelPeriode }} paling lambat
                            <strong>{{ $batasPenutupan->locale('id')->translatedFormat('j F Y, H.i') }} WIT</strong>.
                            Setelah itu periode dikunci dan hanya Admin yang dapat membukanya.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body pt-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Pegawai</th>
                                <th class="text-center">Tugas</th>
                                <th class="text-center">Tepat waktu</th>
                                <th>Rekomendasi</th>
                                <th>Perilaku</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($baris as $item)
                                @php
                                    $pegawai = $item['pegawai'];
                                    $penilaian = $item['penilaian'];
                                    $perilaku = $item['perilaku'];
                                    [$labelStatus, $warnaStatus] = $penilaian?->statusTampilan() ?? ['Belum ada data', 'secondary'];
                                    $rekomendasi = $penilaian?->rekomendasi_rating_hasil_kerja;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $pegawai->nama }}</div>
                                        <div class="small text-body-secondary">{{ $pegawai->profile?->jabatan?->nama }}</div>
                                    </td>
                                    <td class="text-center">{{ $penilaian?->jumlah_tugas ?? '—' }}</td>
                                    <td class="text-center">{{ $penilaian?->persentase_tepat_waktu !== null ? (float) $penilaian->persentase_tepat_waktu.'%' : '—' }}</td>
                                    <td>
                                        @if ($rekomendasi)
                                            <span class="badge bg-{{ $warnaRating[$rekomendasi->value] }}-subtle text-{{ $warnaRating[$rekomendasi->value] }}-emphasis">{{ $rekomendasi->label() }}</span>
                                            @if ($penilaian->rekomendasi_sementara)
                                                <span class="small text-body-secondary">sementara</span>
                                            @endif
                                        @else
                                            <span class="small text-body-secondary">Tidak ada data</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($perilaku?->rating_perilaku)
                                            @php $warnaPerilaku = ['di_bawah_ekspektasi' => 'danger', 'sesuai_ekspektasi' => 'primary', 'di_atas_ekspektasi' => 'success'][$perilaku->rating_perilaku->value]; @endphp
                                            <span class="badge bg-{{ $warnaPerilaku }}-subtle text-{{ $warnaPerilaku }}-emphasis"><i class="bi bi-check2 me-1"></i>{{ $perilaku->rating_perilaku->label() }}</span>
                                        @elseif ($perilaku)
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Rating belum dipilih</span>
                                        @else
                                            <span class="badge bg-body-secondary text-body">Belum diisi</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $warnaStatus }}-subtle text-{{ $warnaStatus }}-emphasis">{{ $labelStatus }}</span>
                                        @if ($penilaian?->predikat)
                                            <div class="small mt-1">{{ $penilaian->predikat->label() }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @php $perluDinilai = $penilaian && ! $penilaian->sudahDitetapkan() && ! $penilaian->terkunci(); @endphp
                                        <a href="{{ route('kinerja.penilaian.show', [$pegawai, $tahun, $bulan]) }}"
                                            class="btn btn-sm {{ $perluDinilai ? 'btn-primary' : 'btn-outline-secondary' }}">
                                            <i class="bi {{ $perluDinilai ? 'bi-clipboard-check' : 'bi-eye' }} me-1"></i>{{ $perluDinilai ? 'Nilai' : 'Lihat' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-body-secondary py-4">Tidak ada bawahan ASN langsung.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

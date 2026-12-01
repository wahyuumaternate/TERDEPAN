@extends('layouts.main')

@section('main')
    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>Umpan Balik Perilaku</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    @if ($daftarBawahan->isNotEmpty())
                        <li class="breadcrumb-item"><a href="{{ route('kinerja.skp-bawahan.index') }}">SKP Bawahan</a></li>
                    @endif
                    <li class="breadcrumb-item active">{{ $pegawai->nama }}</li>
                </ol>
            </nav>
        </div>

        <div class="d-flex gap-2 align-items-center flex-wrap">
            @if ($daftarBawahan->count() > 1)
                <select class="form-select form-select-sm" aria-label="Pilih pegawai" style="width: auto; max-width: 16rem"
                    onchange="window.location = this.value">
                    @foreach ($daftarBawahan as $bawahan)
                        <option value="{{ route('kinerja.penilaian.perilaku.show', [$bawahan, $data['tahun'], $data['bulan']]) }}" @selected($bawahan->is($pegawai))>{{ $bawahan->nama }}</option>
                    @endforeach
                </select>
            @endif

            <div class="btn-group btn-group-sm" role="group" aria-label="Pilih bulan">
                <a class="btn btn-outline-secondary" href="{{ route('kinerja.penilaian.perilaku.show', [$pegawai, $sebelumnya->year, $sebelumnya->month]) }}" title="Bulan sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </a>
                <span class="btn btn-outline-secondary disabled text-body">{{ $data['periode_label'] }}</span>
                @if ($adaBulanBerikutnya)
                    <a class="btn btn-outline-secondary" href="{{ route('kinerja.penilaian.perilaku.show', [$pegawai, $berikutnya->year, $berikutnya->month]) }}" title="Bulan berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                @else
                    <span class="btn btn-outline-secondary disabled"><i class="bi bi-chevron-right"></i></span>
                @endif
            </div>
        </div>
    </div>

    <section class="section">
        <div class="d-flex align-items-center gap-2 mb-3">
            <div>
                <div class="fw-semibold">{{ $pegawai->nama }}</div>
                <div class="small text-body-secondary">{{ $pegawai->profile?->jabatan?->nama }}</div>
            </div>
        </div>

        @include('penugasan::kinerja.penilaian.partials.perilaku', [
            'urlSimpan' => route('kinerja.penilaian.perilaku.update', [$pegawai, $data['tahun'], $data['bulan']]),
        ])
    </section>
@endsection

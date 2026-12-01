@extends('layouts.main')

@section('main')
    <div class="pagetitle">
        <h1>SKP Saya</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">SKP Saya</li>
            </ol>
        </nav>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-8">
                {{-- SKP tahun berjalan --}}
                @if ($skpTahunIni)
                    @php $tahap = $skpTahunIni->tahap(); @endphp
                    <div class="card shadow-sm border-0 border-start border-4 {{ $tahap === 'sesuai' ? 'border-success' : ($tahap === 'dikembalikan' ? 'border-warning' : 'border-primary') }}">
                        <div class="card-body pt-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                <div>
                                    <div class="small text-body-secondary">SKP tahun berjalan</div>
                                    <h4 class="fw-semibold mb-1">SKP {{ $skpTahunIni->tahun }}
                                        @if ($skpTahunIni->versi > 1)<small class="text-body-secondary fs-6">versi {{ $skpTahunIni->versi }}</small>@endif
                                    </h4>
                                    @include('penugasan::kinerja.skp.partials.badge-status', ['skp' => $skpTahunIni])
                                </div>
                                <a href="{{ route('kinerja.skp.show', $skpTahunIni) }}" class="btn btn-primary">
                                    Buka SKP<i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>

                            <div class="row g-2 mt-3 small">
                                <div class="col-sm-4">
                                    <div class="text-body-secondary">Pejabat penilai</div>
                                    <div class="fw-semibold">{{ $skpTahunIni->pejabatPenilai?->nama }}</div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-body-secondary">Jumlah RHK</div>
                                    <div class="fw-semibold">{{ $skpTahunIni->rhk_count }}</div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-body-secondary">Langkah berikutnya</div>
                                    <div class="fw-semibold">
                                        @switch($tahap)
                                            @case('belum_ada_rhk') Salin RHK dari e-Kinerja @break
                                            @case('menunggu') @case('diperbarui') Menunggu pemeriksaan atasan @break
                                            @case('dikembalikan') Perbaiki sesuai catatan @break
                                            @default Isi rencana aksi bulanan
                                        @endswitch
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-journal-plus fs-1 text-primary d-block mb-2"></i>
                            <h5 class="fw-semibold">Belum ada SKP {{ $tahunSekarang }}</h5>
                            <p class="text-body-secondary mb-0">Catat SKP tahun ini dari e-Kinerja BKN agar tugas yang Anda terima dapat dikaitkan ke RHK.</p>
                        </div>
                    </div>
                @endif

                {{-- Riwayat SKP lainnya --}}
                @if ($skpLainnya->isNotEmpty())
                    <div class="card shadow-sm border-0">
                        <div class="card-body pt-3">
                            <h6 class="fw-semibold mb-3">SKP lainnya</h6>
                            <div class="list-group list-group-flush">
                                @foreach ($skpLainnya as $skp)
                                    <a href="{{ route('kinerja.skp.show', $skp) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2 px-0">
                                        <div>
                                            <span class="fw-semibold">SKP {{ $skp->tahun }}</span>
                                            @if ($skp->versi > 1)<span class="text-body-secondary small">versi {{ $skp->versi }}</span>@endif
                                            <div class="small text-body-secondary">{{ $skp->rhk_count }} RHK · {{ $skp->pejabatPenilai?->nama }}</div>
                                        </div>
                                        <div class="d-flex gap-1 flex-wrap justify-content-end">
                                            @unless ($skp->is_aktif)
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis"><i class="bi bi-archive me-1"></i>Tidak aktif</span>
                                            @endunless
                                            @include('penugasan::kinerja.skp.partials.badge-status', ['skp' => $skp])
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                @if ($pilihanTahun !== [])
                    <div class="card shadow-sm border-0">
                        <div class="card-body pt-3">
                            <h6 class="fw-semibold">Catat SKP</h6>

                            @if ($pejabatPenilai)
                                <form method="POST" action="{{ route('kinerja.skp.store') }}">
                                    @csrf
                                    <label class="form-label small" for="tahun">Tahun</label>
                                    <select class="form-select mb-2" id="tahun" name="tahun" required>
                                        @foreach ($pilihanTahun as $tahun)
                                            <option value="{{ $tahun }}" @selected((int) old('tahun', $pilihanTahun[0]) === $tahun)>{{ $tahun }}</option>
                                        @endforeach
                                    </select>
                                    <p class="small text-body-secondary">
                                        Pejabat penilai: <strong>{{ $pejabatPenilai->nama }}</strong> (atasan langsung).
                                        Periode 1 Januari – 31 Desember, dapat diubah kemudian.
                                    </p>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-plus-circle me-1"></i>Catat SKP
                                    </button>
                                </form>
                            @else
                                <div class="alert alert-warning small mb-0">
                                    Atasan langsung Anda belum tercatat, sehingga pejabat penilai SKP tidak dapat ditentukan.
                                    Hubungi admin kepegawaian.
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="card shadow-sm border-0">
                    <div class="card-body pt-3">
                        <h6 class="fw-semibold">Cara mencatat SKP</h6>
                        <ol class="small ps-3 mb-0 d-flex flex-column gap-1">
                            <li>Catat SKP untuk tahun berjalan.</li>
                            <li>Salin setiap <strong>RHK</strong> dan indikatornya persis dari e-Kinerja BKN.</li>
                            <li>Atasan langsung memeriksa dan menandai SKP <strong>sesuai e-Kinerja</strong>.</li>
                            <li>Isi <strong>rencana aksi</strong> setiap bulan paling lambat tanggal {{ config('penugasan.kinerja.batas_isi_rencana_aksi') }}.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

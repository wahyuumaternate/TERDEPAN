@extends('layouts.main')

@section('main')
    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>SKP Bawahan</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">SKP Bawahan</li>
                </ol>
            </nav>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <label class="small text-body-secondary" for="tahun">Tahun</label>
            <select class="form-select form-select-sm" id="tahun" name="tahun" onchange="this.form.submit()" style="width: 6.5rem">
                @foreach ($pilihanTahun as $pilihan)
                    <option value="{{ $pilihan }}" @selected($pilihan === $tahun)>{{ $pilihan }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-outline-secondary" type="submit">Tampilkan</button></noscript>
        </form>
    </div>

    <section class="section">
        <div class="row g-3 mb-3">
            @foreach ([
                'perlu_diperiksa' => ['Perlu Anda periksa', 'bi-clipboard-check', 'primary'],
                'menunggu_pegawai' => ['Menunggu pegawai', 'bi-hourglass-split', 'warning'],
                'sesuai' => ['Sesuai e-Kinerja', 'bi-check-circle', 'success'],
            ] as $kunci => [$label, $ikon, $warna])
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 mb-0 h-100">
                        <div class="card-body py-3 d-flex align-items-center gap-3">
                            <span class="rounded-circle bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 2.75rem; height: 2.75rem;">
                                <i class="bi {{ $ikon }} fs-5"></i>
                            </span>
                            <div>
                                <div class="fs-4 fw-semibold lh-1">{{ $ringkasan[$kunci] }}</div>
                                <div class="small text-body-secondary">{{ $label }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body pt-3">
                <p class="small text-body-secondary">Cocokkan salinan SKP bawahan langsung Anda dengan e-Kinerja BKN, lalu tandai sesuai agar tugas dapat dikaitkan ke RHK mereka.</p>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Pegawai</th>
                                <th class="text-center">RHK</th>
                                <th>Status SKP {{ $tahun }}</th>
                                <th>Perilaku {{ $labelBulanIni }}</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($baris as $item)
                                @php
                                    $pegawai = $item['pegawai'];
                                    $skp = $item['skp'];
                                    $perluDiperiksa = $skp?->perluDiperiksa();
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $pegawai->nama }}</div>
                                        <div class="small text-body-secondary">{{ $pegawai->profile?->jabatan?->nama }}</div>
                                    </td>
                                    <td class="text-center">{{ $skp?->rhk_count ?? '—' }}</td>
                                    <td>
                                        @if ($skp)
                                            @include('penugasan::kinerja.skp.partials.badge-status', ['skp' => $skp])
                                            @if ($skp->versi > 1)
                                                <span class="badge bg-body-secondary text-body ms-1">versi {{ $skp->versi }}</span>
                                            @endif
                                        @else
                                            <span class="badge bg-danger-subtle text-danger-emphasis"><i class="bi bi-x-circle me-1"></i>Belum dicatat</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php $perilaku = $perilakuBulanIni->get($pegawai->id); @endphp
                                        @if ($perilaku?->rating_perilaku)
                                            @php $warnaPerilaku = ['di_bawah_ekspektasi' => 'danger', 'sesuai_ekspektasi' => 'primary', 'di_atas_ekspektasi' => 'success'][$perilaku->rating_perilaku->value]; @endphp
                                            <span class="badge bg-{{ $warnaPerilaku }}-subtle text-{{ $warnaPerilaku }}-emphasis"><i class="bi bi-check2 me-1"></i>{{ $perilaku->rating_perilaku->label() }}</span>
                                        @elseif ($perilaku)
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Rating belum dipilih</span>
                                        @else
                                            <span class="badge bg-body-secondary text-body">Belum diisi</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('kinerja.penilaian.perilaku.show', [$pegawai, now()->year, now()->month]) }}"
                                            class="btn btn-sm btn-outline-primary me-1" title="Umpan balik perilaku {{ $labelBulanIni }}">
                                            <i class="bi bi-people me-1"></i>Perilaku
                                        </a>
                                        @if ($skp)
                                            <a href="{{ route('kinerja.skp.show', [$skp, 'tab' => 'rhk']) }}{{ $perluDiperiksa ? '#pemeriksaan' : '' }}"
                                                class="btn btn-sm {{ $perluDiperiksa ? 'btn-primary' : 'btn-outline-secondary' }}">
                                                <i class="bi {{ $perluDiperiksa ? 'bi-clipboard-check' : 'bi-eye' }} me-1"></i>{{ $perluDiperiksa ? 'Periksa' : 'Lihat' }}
                                            </a>
                                        @else
                                            <span class="small text-body-secondary">Menunggu pegawai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-body-secondary py-4">Tidak ada bawahan ASN langsung.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

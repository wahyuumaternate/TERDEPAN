@extends('layouts.main')

@section('main')
    @php
        $predikat = \Modules\Penugasan\Enums\Predikat::cases();
        $labelPeriode = \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y');
    @endphp

    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>Rekap Pimpinan <x-penugasan::label-uji-coba class="fs-6 align-middle ms-1" /></h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Rekap Pimpinan</li>
                </ol>
            </nav>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select class="form-select form-select-sm" name="bulan" aria-label="Bulan" style="width: 9rem">
                @foreach (range(1, 12) as $pilihan)
                    <option value="{{ $pilihan }}" @selected($pilihan === $bulan)>{{ \Carbon\Carbon::create(null, $pilihan, 1)->locale('id')->translatedFormat('F') }}</option>
                @endforeach
            </select>
            <select class="form-select form-select-sm" name="tahun" aria-label="Tahun" style="width: 6.5rem">
                @foreach ($pilihanTahun as $pilihan)
                    <option value="{{ $pilihan }}" @selected($pilihan === $tahun)>{{ $pilihan }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-secondary" type="submit">Tampilkan</button>
        </form>
    </div>

    <section class="section">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h6 class="card-title my-0 pt-2 pb-0">Sebaran predikat per bidang · {{ $labelPeriode }}{{ $satuBidang ? ' (bidang Anda)' : '' }}</h6>
            </div>
            <div class="card-body pt-3">
                <p class="small text-body-secondary">Batas penetapan: {{ $batas_penutupan->locale('id')->translatedFormat('j F Y, H.i') }} WIT.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Bidang</th>
                                <th class="text-center">Pegawai</th>
                                @foreach ($predikat as $item)
                                    <th class="text-center small">{{ $item->label() }}</th>
                                @endforeach
                                <th class="text-center small">Belum ditetapkan</th>
                                <th class="text-center small">Ditetapkan tepat waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($per_bidang as $baris)
                                <tr>
                                    <td class="fw-semibold">{{ $baris['bidang'] }}</td>
                                    <td class="text-center">{{ $baris['jumlah_pegawai'] }}</td>
                                    @foreach ($predikat as $item)
                                        <td class="text-center">{{ $baris['predikat'][$item->value] ?: '·' }}</td>
                                    @endforeach
                                    <td class="text-center {{ $baris['belum_ditetapkan'] > 0 ? 'text-danger-emphasis fw-semibold' : '' }}">{{ $baris['belum_ditetapkan'] }}</td>
                                    <td class="text-center">{{ $baris['ditetapkan_tepat_waktu'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($predikat) + 4 }}" class="text-center text-body-secondary py-4">Tidak ada pegawai yang dinilai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h6 class="card-title my-0 pt-2 pb-0">Sebaran kualitas tugas per pejabat penilai</h6>
            </div>
            <div class="card-body pt-3">
                <p class="small text-body-secondary">Membantu melihat pola penilaian yang terlalu longgar atau ketat antaratasan.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Pejabat penilai</th>
                                <th class="text-center">Bawahan</th>
                                <th class="text-center">Di Atas</th>
                                <th class="text-center">Sesuai</th>
                                <th class="text-center">Di Bawah</th>
                                <th class="text-center">Rating berbeda dari rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($per_penilai as $baris)
                                <tr>
                                    <td>{{ $baris['penilai'] }}</td>
                                    <td class="text-center">{{ $baris['jumlah_pegawai'] }}</td>
                                    <td class="text-center">{{ $baris['kualitas_di_atas'] }}</td>
                                    <td class="text-center">{{ $baris['kualitas_sesuai'] }}</td>
                                    <td class="text-center">{{ $baris['kualitas_di_bawah'] }}</td>
                                    <td class="text-center">{{ $baris['rating_berbeda_dari_rekomendasi'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-body-secondary py-4">Belum ada rekap pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

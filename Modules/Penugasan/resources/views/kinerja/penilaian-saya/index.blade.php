@extends('layouts.main')

@section('main')
    @php
        $warnaRating = ['di_bawah_ekspektasi' => 'danger', 'sesuai_ekspektasi' => 'primary', 'di_atas_ekspektasi' => 'success'];
        $warnaPredikat = ['sangat_baik' => 'success', 'baik' => 'primary', 'butuh_perbaikan' => 'warning', 'kurang' => 'danger', 'sangat_kurang' => 'danger'];
    @endphp

    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>Penilaian Saya <x-penugasan::label-uji-coba class="fs-6 align-middle ms-1" /></h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Penilaian Saya</li>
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
        </form>
    </div>

    <section class="section">
        <div class="card shadow-sm border-0">
            <div class="card-body pt-3">
                <p class="small text-body-secondary">Rekap, rating, predikat, dan umpan balik tampil setelah pejabat penilai menetapkan penilaian bulan tersebut.</p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Bulan</th>
                                <th>Rating hasil kerja</th>
                                <th>Rating perilaku</th>
                                <th>Predikat</th>
                                <th class="text-end">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bulanTerakhir > 0 ? range($bulanTerakhir, 1) : [] as $bulan)
                                @php $item = $penilaian->get($bulan); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y') }}</td>
                                    @if ($item?->sudahDitetapkan())
                                        <td><span class="badge bg-{{ $warnaRating[$item->rating_hasil_kerja->value] }}-subtle text-{{ $warnaRating[$item->rating_hasil_kerja->value] }}-emphasis">{{ $item->rating_hasil_kerja->label() }}</span></td>
                                        <td><span class="badge bg-{{ $warnaRating[$item->rating_perilaku->value] }}-subtle text-{{ $warnaRating[$item->rating_perilaku->value] }}-emphasis">{{ $item->rating_perilaku->label() }}</span></td>
                                        <td><span class="badge bg-{{ $warnaPredikat[$item->predikat->value] }}-subtle text-{{ $warnaPredikat[$item->predikat->value] }}-emphasis">{{ $item->predikat->label() }}</span></td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('kinerja.penilaian.show', [auth()->user(), $tahun, $bulan]) }}"><i class="bi bi-eye me-1"></i>Lihat</a>
                                        </td>
                                    @else
                                        <td colspan="3" class="text-body-secondary small">{{ $item?->terkunci() ? 'Periode dikunci tanpa penetapan' : 'Belum ditetapkan' }}</td>
                                        <td></td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada periode pada tahun ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if ($triwulan->isNotEmpty())
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white">
                    <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-calendar3 me-2 text-primary"></i>Rekap Triwulan</h6>
                </div>
                <div class="card-body pt-3">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Triwulan</th>
                                    <th class="text-center">Tugas</th>
                                    <th class="text-center">Tepat waktu</th>
                                    <th class="text-center">Kualitas Di Atas / Sesuai / Di Bawah</th>
                                    <th>Rekomendasi rating</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($triwulan as $ke => $rekap)
                                    <tr>
                                        <td class="fw-semibold">Triwulan {{ $ke }}</td>
                                        <td class="text-center">{{ $rekap['total']['jumlah_tugas'] }}</td>
                                        <td class="text-center">{{ $rekap['total']['persentase_tepat_waktu'] !== null ? $rekap['total']['persentase_tepat_waktu'].'%' : '—' }}</td>
                                        <td class="text-center">{{ $rekap['total']['jumlah_kualitas_di_atas'] }} / {{ $rekap['total']['jumlah_kualitas_sesuai'] }} / {{ $rekap['total']['jumlah_kualitas_di_bawah'] }}</td>
                                        <td>{{ $rekap['rekomendasi']['rating']?->label() ?? 'Tidak ada data' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection

@extends('layouts.main')

@php
    use Modules\Penugasan\Enums\Predikat;
    use Modules\Penugasan\Enums\RatingEkspektasi;
    use Modules\Penugasan\Services\DetailPenilaianPeriodik;

    $labelPeriode = \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y');
    $warnaRating = ['di_bawah_ekspektasi' => 'danger', 'sesuai_ekspektasi' => 'primary', 'di_atas_ekspektasi' => 'success'];
    [$labelStatus, $warnaStatus] = $penilaian->statusTampilan();
    $rekomendasiRating = $rekomendasi['rating'];
    $kuadran = [];
    foreach (RatingEkspektasi::cases() as $hasil) {
        foreach (RatingEkspektasi::cases() as $perilakuKasus) {
            $kuadran[$hasil->value][$perilakuKasus->value] = Predikat::dariKuadran($hasil, $perilakuKasus)->label();
        }
    }
    $urlPenilaian = [
        'umpanBalikRhk' => route('kinerja.penilaian.umpan-balik-rhk', [$pegawai, $tahun, $bulan]),
        'tetapkan' => route('kinerja.penilaian.tetapkan', [$pegawai, $tahun, $bulan]),
        'bukaKunci' => route('kinerja.penilaian.buka-kunci', [$pegawai, $tahun, $bulan]),
    ];
    $persenKualitas = fn (int $jumlah): string => $penilaian->jumlah_terverifikasi > 0 ? round($jumlah / $penilaian->jumlah_terverifikasi * 100).'%' : '—';
@endphp

@section('main')
    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>Penilaian Kinerja <x-penugasan::label-uji-coba class="fs-6 align-middle ms-1" /></h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    @if ($milikSendiri)
                        <li class="breadcrumb-item"><a href="{{ route('kinerja.penilaian-saya.index', ['tahun' => $tahun]) }}">Penilaian Saya</a></li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ route('kinerja.penilaian.index', ['periode' => sprintf('%d-%02d', $tahun, $bulan)]) }}">Penilaian Bawahan</a></li>
                    @endif
                    <li class="breadcrumb-item active">{{ $pegawai->nama }}</li>
                </ol>
            </nav>
        </div>
        @unless ($milikSendiri)
            <div class="btn-group btn-group-sm" role="group" aria-label="Pilih bulan">
                <a class="btn btn-outline-secondary" href="{{ route('kinerja.penilaian.show', [$pegawai, $sebelumnya->year, $sebelumnya->month]) }}" title="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                <span class="btn btn-outline-secondary disabled text-body">{{ $labelPeriode }}</span>
                @if ($berikutnya)
                    <a class="btn btn-outline-secondary" href="{{ route('kinerja.penilaian.show', [$pegawai, $berikutnya->year, $berikutnya->month]) }}" title="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="btn btn-outline-secondary disabled"><i class="bi bi-chevron-right"></i></span>
                @endif
            </div>
        @endunless
    </div>

    <section class="section">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <div class="fw-semibold fs-5">{{ $pegawai->nama }}</div>
                <div class="small text-body-secondary">{{ $pegawai->profile?->jabatan?->nama }} · {{ $labelPeriode }}</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a class="btn btn-sm btn-outline-secondary" href="{{ $milikSendiri ? route('kinerja.laporan.show', ['periode' => sprintf('%d-%02d', $tahun, $bulan)]) : route('kinerja.laporan.pegawai', [$pegawai, 'periode' => sprintf('%d-%02d', $tahun, $bulan)]) }}">
                    <i class="bi bi-file-earmark-text me-1"></i>Laporan bulanan
                </a>
                <span class="badge bg-{{ $warnaStatus }}-subtle text-{{ $warnaStatus }}-emphasis fs-6">{{ $labelStatus }}</span>
            </div>
        </div>

        @if ($penilaian->terkunci())
            <div class="alert alert-secondary d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><i class="bi bi-lock me-1"></i>Periode ini dikunci{{ $penilaian->dikunci_at ? ' sejak '.$penilaian->dikunci_at->locale('id')->translatedFormat('j M Y, H.i').' WIT' : '' }}. Tugas, verifikasi, umpan balik, dan penetapan tidak dapat diubah.</div>
                @if ($izin['bukaKunci'])
                    <button type="button" class="btn btn-sm btn-outline-dark" id="tombolBukaKunci"><i class="bi bi-unlock me-1"></i>Buka kunci</button>
                @endif
            </div>
        @endif

        @if ($penilaian->rekomendasiBerubahSetelahPenetapan() && ! $milikSendiri)
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle me-1"></i>Rekomendasi sistem berubah setelah penetapan
                (saat ditetapkan: {{ $penilaian->rekomendasi_saat_penetapan?->label() ?? 'tidak ada data' }},
                sekarang: {{ $rekomendasiRating?->label() ?? 'tidak ada data' }}). Tinjau kembali bila perlu.
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-8">
                {{-- Rekap bulanan (FR-6.1) dan rekomendasi (FR-6.2) --}}
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white">
                        <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-bar-chart me-2 text-primary"></i>Rekap Hasil Kerja</h6>
                    </div>
                    <div class="card-body pt-3">
                        <div class="row g-2 mb-3 text-center">
                            @php
                                $kotakRekap = [
                                ['Tugas jatuh tempo', $penilaian->jumlah_tugas, null],
                                ['Tepat waktu', $penilaian->persentase_tepat_waktu !== null ? (float) $penilaian->persentase_tepat_waktu.'%' : '—', $penilaian->jumlah_tepat_waktu.' tepat · '.$penilaian->jumlah_terlambat.' terlambat'],
                                ['Kuantitas tercapai', $penilaian->jumlah_kuantitas_tercapai.' / '.$penilaian->jumlah_terverifikasi, 'dari tugas terverifikasi'],
                                ['Revisi · Ditolak', $penilaian->jumlah_revisi.' · '.$penilaian->jumlah_ditolak, null],
                            ];
                            @endphp
                            @foreach ($kotakRekap as [$label, $nilai, $keterangan])
                                <div class="col-6 col-md-3">
                                    <div class="border rounded-3 p-2 h-100">
                                        <div class="small text-body-secondary">{{ $label }}</div>
                                        <div class="fs-5 fw-semibold">{{ $nilai }}</div>
                                        @if ($keterangan)
                                            <div class="small text-body-secondary">{{ $keterangan }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="small mb-3">
                            <span class="text-body-secondary me-2">Kualitas ({{ $penilaian->jumlah_terverifikasi }} terverifikasi):</span>
                            <span class="badge bg-success-subtle text-success-emphasis">Di Atas {{ $penilaian->jumlah_kualitas_di_atas }} ({{ $persenKualitas($penilaian->jumlah_kualitas_di_atas) }})</span>
                            <span class="badge bg-primary-subtle text-primary-emphasis">Sesuai {{ $penilaian->jumlah_kualitas_sesuai }}</span>
                            <span class="badge bg-danger-subtle text-danger-emphasis">Di Bawah {{ $penilaian->jumlah_kualitas_di_bawah }} ({{ $persenKualitas($penilaian->jumlah_kualitas_di_bawah) }})</span>
                            <span class="ms-2 text-body-secondary">Rencana aksi tanpa realisasi: <strong class="text-body">{{ $penilaian->jumlah_rencana_aksi_tanpa_realisasi }}</strong> dari {{ $penilaian->jumlah_rencana_aksi }}</span>
                        </div>

                        <div class="border rounded-3 p-3 bg-body-tertiary">
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="small text-body-secondary">Rekomendasi sistem:</span>
                                @if ($rekomendasiRating)
                                    <span class="badge bg-{{ $warnaRating[$rekomendasiRating->value] }}-subtle text-{{ $warnaRating[$rekomendasiRating->value] }}-emphasis fs-6">{{ $rekomendasiRating->label() }}</span>
                                @else
                                    <span class="badge bg-body-secondary text-body">Tidak ada data</span>
                                @endif
                                @if ($rekomendasi['sementara'] && $rekomendasiRating)
                                    <span class="small text-body-secondary" title="Syarat rencana aksi baru diperhitungkan setelah batas penutupan">· sementara sampai {{ $batas_penutupan->locale('id')->translatedFormat('j M Y') }}</span>
                                @endif
                            </div>
                            <ul class="small mb-0 ps-3">
                                @foreach ($rekomendasi['alasan'] as $alasan)
                                    <li>{{ $alasan }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Tugas per RHK + umpan balik hasil kerja per RHK (FR-6.4, FR-4.9) --}}
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white">
                        <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-list-check me-2 text-primary"></i>Hasil Kerja per RHK</h6>
                    </div>
                    <div class="card-body pt-3" id="panelHasilKerja">
                        @unless ($skp_ada)
                            <div class="alert alert-warning small">Pegawai belum mencatat SKP aktif tahun {{ $tahun }}, sehingga tugas belum dapat dikelompokkan per RHK.</div>
                        @endunless

                        @php
                            $kelompok = $rhk->map(fn ($item) => ['rhk' => $item, 'tugas' => $tugas_per_rhk->get($item->id) ?? collect()]);
                            if ($tugas_per_rhk->has(DetailPenilaianPeriodik::KUNCI_TANPA_RHK)) {
                                $kelompok->push(['rhk' => null, 'tugas' => $tugas_per_rhk->get(DetailPenilaianPeriodik::KUNCI_TANPA_RHK)]);
                            }
                        @endphp

                        @forelse ($kelompok as $grup)
                            @php $itemRhk = $grup['rhk']; @endphp
                            <div class="mb-4">
                                <div class="d-flex gap-2 align-items-start mb-2">
                                    @if ($itemRhk)
                                        <span class="badge {{ $itemRhk->jenis === 'utama' ? 'bg-primary-subtle text-primary-emphasis' : 'bg-info-subtle text-info-emphasis' }} mt-1">{{ ucfirst($itemRhk->jenis) }}</span>
                                        <div class="fw-semibold">{{ $itemRhk->teks_rhk }}</div>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis mt-1">Lain-lain</span>
                                        <div class="fw-semibold">Tugas tanpa rencana aksi RHK</div>
                                    @endif
                                </div>

                                @if ($grup['tugas']->isEmpty())
                                    <p class="small text-body-secondary mb-2">Tidak ada tugas jatuh tempo pada bulan ini.</p>
                                @else
                                    <div class="table-responsive mb-2">
                                        <table class="table table-sm align-middle mb-0 small">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Tugas</th>
                                                    <th>Status</th>
                                                    <th>Waktu</th>
                                                    <th>Kualitas</th>
                                                    <th>Kuantitas</th>
                                                    <th class="text-center">Revisi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($grup['tugas'] as $tugas)
                                                    @php $verifikasiTerakhir = $tugas->verifikasi->first(); @endphp
                                                    <tr>
                                                        <td>
                                                            <a href="{{ route('penugasan.show', $tugas->id) }}" class="fw-semibold">{{ $tugas->nama_tugas }}</a>
                                                            <div class="text-body-secondary">
                                                                {{ $tugas->deadlineLabel() }}
                                                                @if ($tugas->pemberi_tugas_id !== $penilaian->penilai_id && $tugas->pemberiTugas)
                                                                    · <span class="text-info-emphasis">diberikan oleh {{ $tugas->pemberiTugas->nama }}</span>
                                                                @endif
                                                            </div>
                                                            @if ($verifikasiTerakhir?->catatan)
                                                                <div class="text-body-secondary fst-italic">“{{ \Illuminate\Support\Str::limit($verifikasiTerakhir->catatan, 120) }}”</div>
                                                            @endif
                                                        </td>
                                                        <td>{{ $tugas->statusLabel() }}</td>
                                                        <td>
                                                            @if ($tugas->ketepatan_waktu)
                                                                <span class="{{ $tugas->ketepatan_waktu->value === 'terlambat' ? 'text-danger-emphasis' : 'text-success-emphasis' }}">{{ $tugas->ketepatan_waktu->label() }}</span>
                                                            @elseif ($tugas->deadline_terbaru?->isPast())
                                                                <span class="text-danger-emphasis">Terlambat</span>
                                                            @else
                                                                <span class="text-body-secondary">Berjalan</span>
                                                            @endif
                                                        </td>
                                                        <td>{{ $tugas->kualitas?->label() ?? '—' }}</td>
                                                        <td>{{ $tugas->kuantitas_tercapai === null ? '—' : ($tugas->kuantitas_tercapai ? 'Tercapai' : 'Tidak') }}</td>
                                                        <td class="text-center">{{ $tugas->jumlah_revisi }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif

                                @if ($itemRhk)
                                    @if ($izin['tetapkan'])
                                        <label class="form-label small text-body-secondary mb-1" for="ubRhk-{{ $itemRhk->id }}">Umpan balik hasil kerja</label>
                                        <textarea class="form-control form-control-sm" rows="2" maxlength="2000" id="ubRhk-{{ $itemRhk->id }}"
                                            data-rhk="{{ $itemRhk->id }}" placeholder="Opsional">{{ $umpan_balik_rhk->get($itemRhk->id) }}</textarea>
                                    @elseif ($umpan_balik_rhk->get($itemRhk->id))
                                        <div class="small border-start border-3 border-primary-subtle ps-2">
                                            <span class="text-body-secondary">Umpan balik:</span> {{ $umpan_balik_rhk->get($itemRhk->id) }}
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @empty
                            <p class="text-body-secondary small mb-0">Tidak ada RHK maupun tugas pada bulan ini.</p>
                        @endforelse

                        @if ($izin['tetapkan'] && $rhk->isNotEmpty())
                            <div class="d-flex justify-content-end align-items-center gap-2">
                                <small class="text-body-secondary" id="statusUmpanBalikRhk"></small>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="tombolSimpanUmpanBalikRhk"><i class="bi bi-save me-1"></i>Simpan umpan balik hasil kerja</button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Umpan balik perilaku (E5) --}}
                @include('penugasan::kinerja.penilaian.partials.perilaku', [
                    'data' => $perilaku,
                    'bisaKelola' => $izin['kelolaPerilaku'],
                    'bisaDiisi' => true,
                    'urlSimpan' => route('kinerja.penilaian.perilaku.update', [$pegawai, $tahun, $bulan]),
                ])
            </div>

            {{-- Penetapan (FR-6.5–6.7) --}}
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 position-sticky" style="top: 5rem;">
                    <div class="card-header bg-white">
                        <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-award me-2 text-primary"></i>Penetapan</h6>
                    </div>
                    <div class="card-body pt-3">
                        @if ($izin['tetapkan'])
                            <form id="formPenetapan" novalidate>
                                <label class="form-label fw-semibold">Rating hasil kerja</label>
                                <div class="vstack gap-1 mb-3">
                                    @foreach (RatingEkspektasi::cases() as $rating)
                                        @php
                                            $terpilih = $penilaian->rating_hasil_kerja ?? $rekomendasiRating;
                                        @endphp
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="rating_hasil_kerja" id="rhk-{{ $rating->value }}" value="{{ $rating->value }}" @checked($terpilih === $rating)>
                                            <label class="form-check-label" for="rhk-{{ $rating->value }}">
                                                {{ $rating->label() }}
                                                @if ($rekomendasiRating === $rating)
                                                    <span class="badge bg-primary-subtle text-primary-emphasis ms-1">Rekomendasi</span>
                                                @endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>

                                <div id="bagianAlasan" class="mb-3 {{ ($penilaian->rating_hasil_kerja ?? $rekomendasiRating) === $rekomendasiRating && $rekomendasiRating ? 'd-none' : '' }}">
                                    <label class="form-label" for="alasanPenyesuaian">Alasan berbeda dari rekomendasi <span class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-sm" id="alasanPenyesuaian" rows="3" maxlength="2000">{{ $penilaian->alasan_penyesuaian }}</textarea>
                                </div>

                                <div class="small mb-1">Rating perilaku: <strong id="ratingPerilakuTeks">{{ $perilaku['rating_perilaku_label'] ?? 'belum dipilih' }}</strong></div>
                                <div class="small mb-3">Predikat: <strong id="pratinjauPredikat">—</strong></div>

                                <button type="submit" class="btn btn-primary w-100" id="tombolTetapkan">
                                    <i class="bi bi-check2-circle me-1"></i>{{ $penilaian->sudahDitetapkan() ? 'Ubah Penetapan' : 'Tetapkan Penilaian' }}
                                </button>
                                <div class="form-text">Umpan balik hasil kerja ikut tersimpan saat menetapkan.</div>
                            </form>
                        @elseif ($penilaian->sudahDitetapkan())
                            <dl class="row small mb-0">
                                <dt class="col-6">Rating hasil kerja</dt>
                                <dd class="col-6">{{ $penilaian->rating_hasil_kerja->label() }}</dd>
                                <dt class="col-6">Rating perilaku</dt>
                                <dd class="col-6">{{ $penilaian->rating_perilaku?->label() }}</dd>
                                <dt class="col-6">Predikat</dt>
                                <dd class="col-6 fw-semibold">{{ $penilaian->predikat?->label() }}</dd>
                                @if ($penilaian->alasan_penyesuaian)
                                    <dt class="col-12">Alasan penyesuaian</dt>
                                    <dd class="col-12">{{ $penilaian->alasan_penyesuaian }}</dd>
                                @endif
                                <dt class="col-12 text-body-secondary fw-normal">Ditetapkan {{ $penilaian->penilai?->nama }}, {{ $penilaian->ditetapkan_at?->locale('id')->translatedFormat('j M Y H.i') }} WIT</dt>
                            </dl>
                        @else
                            <p class="small text-body-secondary mb-0">Belum ditetapkan oleh pejabat penilai.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function() {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const KUADRAN = @json($kuadran);
            const REKOMENDASI = @json($rekomendasiRating?->value);
            const RUTE = @json($urlPenilaian);

            async function kirim(url, method, payload) {
                const respons = await fetch(url, {
                    method,
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify(payload)
                });
                const data = await respons.json().catch(() => ({}));
                const pesan = data.errors ? Object.values(data.errors).flat()[0] : data.message;
                return { ok: respons.ok, pesan };
            }

            function umpanBalikRhk() {
                const hasil = {};
                document.querySelectorAll('textarea[data-rhk]').forEach(el => hasil[el.dataset.rhk] = el.value);
                return hasil;
            }

            const tombolSimpanRhk = document.getElementById('tombolSimpanUmpanBalikRhk');
            tombolSimpanRhk?.addEventListener('click', async () => {
                const status = document.getElementById('statusUmpanBalikRhk');
                status.textContent = 'Menyimpan…';
                const hasil = await kirim(RUTE.umpanBalikRhk, 'PUT', { umpan_balik_rhk: umpanBalikRhk() });
                status.textContent = hasil.ok ? 'Tersimpan pukul ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '';
                if (!hasil.ok) Swal.fire('Gagal', hasil.pesan || 'Terjadi kesalahan', 'error');
            });

            const form = document.getElementById('formPenetapan');
            if (form) {
                const nilai = name => document.querySelector(`input[name="${name}"]:checked`)?.value;

                function perbarui() {
                    const hasilKerja = nilai('rating_hasil_kerja');
                    const perilaku = nilai('rating_perilaku');
                    document.getElementById('bagianAlasan').classList.toggle('d-none', !!REKOMENDASI && hasilKerja === REKOMENDASI);
                    document.getElementById('pratinjauPredikat').textContent = hasilKerja && perilaku ? KUADRAN[hasilKerja][perilaku] : '— (pilih rating perilaku)';
                    const labelPerilaku = perilaku ? document.querySelector(`label[for="rating-${perilaku}"]`)?.textContent.trim() : null;
                    document.getElementById('ratingPerilakuTeks').textContent = labelPerilaku || 'belum dipilih';
                }

                document.querySelectorAll('input[name="rating_hasil_kerja"], input[name="rating_perilaku"]').forEach(el => el.addEventListener('change', perbarui));
                perbarui();

                form.addEventListener('submit', async e => {
                    e.preventDefault();
                    const hasil = await kirim(RUTE.tetapkan, 'POST', {
                        rating_hasil_kerja: nilai('rating_hasil_kerja'),
                        alasan_penyesuaian: document.getElementById('alasanPenyesuaian').value,
                        umpan_balik_rhk: umpanBalikRhk()
                    });
                    if (!hasil.ok) {
                        Swal.fire('Belum dapat ditetapkan', hasil.pesan || 'Terjadi kesalahan', 'warning');
                        return;
                    }
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: hasil.pesan, timer: 1600, showConfirmButton: false })
                        .then(() => window.location.reload());
                });
            }

            document.getElementById('tombolBukaKunci')?.addEventListener('click', async () => {
                const { value: alasan } = await Swal.fire({
                    title: 'Buka kunci penilaian?',
                    input: 'textarea',
                    inputLabel: 'Alasan (tercatat di jejak audit)',
                    inputValidator: v => (!v || v.trim().length < 5) ? 'Alasan wajib diisi' : undefined,
                    showCancelButton: true,
                    confirmButtonText: 'Buka kunci',
                    cancelButtonText: 'Batal'
                });
                if (!alasan) return;
                const hasil = await kirim(RUTE.bukaKunci, 'POST', { alasan });
                if (!hasil.ok) {
                    Swal.fire('Gagal', hasil.pesan || 'Terjadi kesalahan', 'error');
                    return;
                }
                Swal.fire({ icon: 'success', title: 'Berhasil', text: hasil.pesan, timer: 1600, showConfirmButton: false })
                    .then(() => window.location.reload());
            });
        })();
    </script>
@endpush

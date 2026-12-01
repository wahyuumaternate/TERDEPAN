@extends('layouts.main')

@php
    $judulLainLain = $laporan->modeKegiatan ? 'Kegiatan Bulan Ini' : 'Tugas Lain-lain';
    $ruteJs = [
        'realisasi' => route('kinerja.laporan.realisasi.simpan', ['rencanaAksi' => '__RA__']),
        'cabut' => route('kinerja.laporan.bukti-link.cabut', ['link' => '__LINK__']),
    ];
    $penutupLabel = [
        'rating_hasil_kerja' => 'Rating hasil kerja',
        'rating_perilaku' => 'Rating perilaku',
        'umpan_balik_perilaku' => 'Umpan balik perilaku',
        'predikat' => 'Predikat',
    ];
@endphp

@section('main')
    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1>
                {{ $laporan->modeKegiatan ? 'Laporan Kegiatan Bulanan' : 'Laporan Kinerja Bulanan' }}
                @if ($laporan->final())
                    <span class="badge bg-success-subtle text-success-emphasis fs-6 align-middle">Final</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary-emphasis fs-6 align-middle">Draf</span>
                @endif
                @unless ($laporan->modeKegiatan)
                    @if ($laporan->isUjiCoba)
                        <x-penugasan::label-uji-coba class="fs-6 align-middle" />
                    @endif
                @endunless
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Laporan Bulanan</li>
                </ol>
            </nav>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
            <label class="small text-body-secondary" for="periode">Periode</label>
            <select class="form-select form-select-sm" id="periode" name="periode" onchange="this.form.submit()" style="width: 11rem">
                @foreach ($pilihanBulan as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($nilai === sprintf('%d-%02d', $laporan->tahun, $laporan->bulan))>{{ $label }}</option>
                @endforeach
            </select>
            @if ($milikSendiri)
                @php $parameterPeriode = ['periode' => sprintf('%d-%02d', $laporan->tahun, $laporan->bulan)]; @endphp
                <div class="btn-group btn-group-sm">
                    <a class="btn btn-outline-secondary" href="{{ route('kinerja.laporan.pdf', $parameterPeriode) }}"><i class="bi bi-filetype-pdf me-1"></i>PDF</a>
                    <a class="btn btn-outline-secondary" href="{{ route('kinerja.laporan.excel', $parameterPeriode) }}"><i class="bi bi-filetype-csv me-1"></i>Excel (CSV)</a>
                </div>
            @endif
        </form>
    </div>

    <section class="section">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body py-3 d-flex flex-wrap gap-4 small">
                <div><span class="text-body-secondary">Pegawai</span><div class="fw-semibold">{{ $laporan->pegawai->nama }}</div><div class="text-body-secondary">{{ $laporan->pegawai->profile?->nomor_identitas }}</div></div>
                <div><span class="text-body-secondary">Jabatan</span><div class="fw-semibold">{{ $laporan->pegawai->profile?->jabatan?->nama ?? '—' }}</div></div>
                @unless ($laporan->modeKegiatan)
                    <div><span class="text-body-secondary">Pejabat penilai</span><div class="fw-semibold">{{ $laporan->pejabatPenilai?->nama ?? '—' }}</div></div>
                @endunless
                <div><span class="text-body-secondary">Periode</span><div class="fw-semibold">{{ $laporan->labelPeriode() }}</div></div>
            </div>
        </div>

        @if ($laporan->terkunci)
            <div class="alert alert-secondary small"><i class="bi bi-lock me-1"></i>Periode ini sudah dikunci; realisasi tidak dapat disunting lagi.</div>
        @elseif (! $laporan->final() && ! $laporan->modeKegiatan)
            <div class="alert alert-light border small mb-3">
                <i class="bi bi-info-circle me-1"></i>Laporan masih <strong>Draf</strong>: realisasi bisa bertambah sampai tugas diverifikasi, dan penilaian atasan tampil setelah ditetapkan.
            </div>
        @endif

        @if (! $laporan->modeKegiatan && $laporan->rhk === [])
            <div class="alert alert-warning small">Belum ada SKP aktif tahun {{ $laporan->tahun }}. Catat SKP lebih dulu di menu <a href="{{ route('kinerja.skp.index') }}">SKP Saya</a>.</div>
        @endif

        @foreach ($laporan->rhk as $indeks => $rhk)
            @php $salin = $teks['rhk'][$indeks]; @endphp
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="card-title my-0 pt-2 pb-0">
                        RHK {{ $rhk['nomor'] }}
                        <span class="badge {{ $rhk['jenis'] === 'utama' ? 'bg-primary-subtle text-primary-emphasis' : 'bg-info-subtle text-info-emphasis' }} ms-1">{{ ucfirst($rhk['jenis']) }}</span>
                    </h6>
                    <x-penugasan::tombol-salin :teks="$salin['semua']" label="Salin semua" class="btn-outline-primary" />
                </div>
                <div class="card-body pt-3">
                    {{-- (1) RHK --}}
                    <div class="d-flex justify-content-between gap-3 mb-3">
                        <div>
                            <div class="small text-body-secondary">RHK</div>
                            <div class="fw-semibold">{{ $rhk['teks_rhk'] }}</div>
                        </div>
                        <x-penugasan::tombol-salin :teks="$salin['rhk']" class="flex-shrink-0 align-self-start" />
                    </div>

                    {{-- (2) Rencana aksi & (3) Realisasi --}}
                    @forelse ($rhk['rencana_aksi'] as $ra)
                        <div class="border rounded-3 p-3 mb-2">
                            <div class="d-flex justify-content-between gap-3 mb-2">
                                <div>
                                    <div class="small text-body-secondary">Rencana aksi bulan ini{{ count($rhk['rencana_aksi']) > 1 ? ' #'.$loop->iteration : '' }}</div>
                                    <div>{{ $ra['uraian'] }}</div>
                                    @if ($ra['target'])
                                        <div class="small text-body-secondary">Target: {{ $ra['target'] }}</div>
                                    @endif
                                </div>
                                <x-penugasan::tombol-salin :teks="$ra['uraian']" class="flex-shrink-0 align-self-start" />
                            </div>

                            <div class="d-flex justify-content-between gap-3 realisasi" data-ra="{{ $ra['id'] }}">
                                <div class="flex-grow-1">
                                    <div class="small text-body-secondary">
                                        Realisasi
                                        @if ($ra['is_disunting'])
                                            <span class="badge bg-info-subtle text-info-emphasis ms-1">disunting</span>
                                        @endif
                                        @if ($ra['belum_ada_realisasi'])
                                            <span class="badge bg-warning-subtle text-warning-emphasis ms-1">{{ __('penugasan::kinerja.belum_ada_realisasi', [], 'id') }}</span>
                                        @endif
                                    </div>
                                    <div class="teks-realisasi" style="white-space: pre-line">{{ $ra['realisasi'] ?: '—' }}</div>
                                    @if ($bisaSunting)
                                        <div class="form-sunting d-none mt-2">
                                            <textarea class="form-control form-control-sm" rows="4" maxlength="5000">{{ $ra['realisasi'] }}</textarea>
                                            <div class="d-flex gap-2 mt-2 flex-wrap">
                                                <button type="button" class="btn btn-sm btn-primary tombol-simpan-realisasi"><i class="bi bi-save me-1"></i>Simpan</button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary tombol-batal-realisasi">Batal</button>
                                                @if ($ra['is_disunting'])
                                                    <button type="button" class="btn btn-sm btn-outline-warning tombol-reset-realisasi ms-auto"><i class="bi bi-arrow-counterclockwise me-1"></i>Kembalikan ke otomatis</button>
                                                @endif
                                            </div>
                                            @if ($ra['is_disunting'] && $ra['realisasi_otomatis'])
                                                <div class="form-text">Kalimat otomatis: {{ $ra['realisasi_otomatis'] }}</div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                <div class="d-flex flex-column gap-1 flex-shrink-0 align-self-start">
                                    <x-penugasan::tombol-salin :teks="$ra['realisasi']" />
                                    @if ($bisaSunting)
                                        <button type="button" class="btn btn-sm btn-outline-secondary tombol-sunting-realisasi"><i class="bi bi-pencil me-1"></i>Sunting</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="small text-body-secondary mb-2">Belum ada rencana aksi untuk bulan ini.</div>
                    @endforelse

                    {{-- (4) Bukti dukung --}}
                    <div class="d-flex justify-content-between gap-3 mt-3">
                        <div class="text-break">
                            <div class="small text-body-secondary">Bukti dukung</div>
                            @if ($rhk['link_bukti_dukung'])
                                <a href="{{ $rhk['link_bukti_dukung'] }}" target="_blank" rel="noopener">{{ $rhk['link_bukti_dukung'] }}</a>
                                @if ($milikSendiri)
                                    <button type="button" class="btn btn-link btn-sm text-danger p-0 ms-2 tombol-cabut-link" data-link="{{ $rhk['link_id'] }}">cabut</button>
                                @endif
                            @else
                                <span class="text-body-secondary">Belum ada bukti dukung dari tugas yang Diterima.</span>
                            @endif
                        </div>
                        <x-penugasan::tombol-salin :teks="$salin['bukti_dukung']" class="flex-shrink-0 align-self-start" />
                    </div>

                    {{-- (5) Umpan balik atasan --}}
                    <div class="d-flex justify-content-between gap-3 mt-3">
                        <div>
                            <div class="small text-body-secondary">Umpan balik atasan</div>
                            <div style="white-space: pre-line">{{ $rhk['umpan_balik_atasan'] ?? ($laporan->tampilkanPenilaian ? '—' : 'Tampil setelah penilaian ditetapkan.') }}</div>
                        </div>
                        <x-penugasan::tombol-salin :teks="$salin['umpan_balik_atasan']" class="flex-shrink-0 align-self-start" />
                    </div>

                    @if ($rhk['tugas'] !== [])
                        <details class="mt-3 small">
                            <summary class="text-body-secondary">Tugas pada RHK ini ({{ count($rhk['tugas']) }})</summary>
                            @include('penugasan::kinerja.laporan.partials.tabel-tugas', ['tugas' => $rhk['tugas']])
                        </details>
                    @endif
                </div>
            </div>
        @endforeach

        {{-- FR-7.6 / FR-7.10 --}}
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white">
                <h6 class="card-title my-0 pt-2 pb-0">{{ $judulLainLain }}</h6>
            </div>
            <div class="card-body pt-3">
                <div class="d-flex justify-content-between gap-3 mb-3">
                    <div>
                        <div class="small text-body-secondary">Realisasi</div>
                        <div>{{ $laporan->tugasLainLain['realisasi'] ?: 'Tidak ada tugas Diterima.' }}</div>
                    </div>
                    <x-penugasan::tombol-salin :teks="$teks['tugas_lain_lain']['realisasi']" class="flex-shrink-0 align-self-start" />
                </div>
                <div class="d-flex justify-content-between gap-3">
                    <div class="text-break">
                        <div class="small text-body-secondary">Bukti dukung</div>
                        @if ($laporan->tugasLainLain['link_bukti_dukung'])
                            <a href="{{ $laporan->tugasLainLain['link_bukti_dukung'] }}" target="_blank" rel="noopener">{{ $laporan->tugasLainLain['link_bukti_dukung'] }}</a>
                            @if ($milikSendiri)
                                <button type="button" class="btn btn-link btn-sm text-danger p-0 ms-2 tombol-cabut-link" data-link="{{ $laporan->tugasLainLain['link_id'] }}">cabut</button>
                            @endif
                        @else
                            <span class="text-body-secondary">—</span>
                        @endif
                    </div>
                    <x-penugasan::tombol-salin :teks="$teks['tugas_lain_lain']['bukti_dukung']" class="flex-shrink-0 align-self-start" />
                </div>
                @if ($laporan->tugasLainLain['tugas'] !== [])
                    <details class="mt-3 small" @if ($laporan->modeKegiatan) open @endif>
                        <summary class="text-body-secondary">Daftar tugas ({{ count($laporan->tugasLainLain['tugas']) }})</summary>
                        @include('penugasan::kinerja.laporan.partials.tabel-tugas', ['tugas' => $laporan->tugasLainLain['tugas']])
                    </details>
                @endif
            </div>
        </div>

        {{-- FR-7.5 --}}
        @unless ($laporan->modeKegiatan)
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white">
                    <h6 class="card-title my-0 pt-2 pb-0">Penutup</h6>
                </div>
                <div class="card-body pt-3">
                    @foreach ($penutupLabel as $kunci => $label)
                        <div class="d-flex justify-content-between gap-3 {{ $loop->last ? '' : 'mb-3' }}">
                            <div>
                                <div class="small text-body-secondary">{{ $label }}</div>
                                <div style="white-space: pre-line">{{ $laporan->penutup[$kunci] ?? __('penugasan::kinerja.belum_ditetapkan', [], 'id') }}</div>
                                @if ($kunci === 'rating_hasil_kerja' && $laporan->penutup['rekomendasi'])
                                    <div class="small text-body-secondary">Rekomendasi sistem: {{ $laporan->penutup['rekomendasi'] }}</div>
                                @endif
                            </div>
                            <x-penugasan::tombol-salin :teks="$teks['penutup'][$kunci]" class="flex-shrink-0 align-self-start" />
                        </div>
                    @endforeach
                </div>
            </div>
        @endunless
    </section>
@endsection

@if ($bisaSunting || $milikSendiri)
    @push('scripts')
        <script>
            (function() {
                const csrf = document.querySelector('meta[name="csrf-token"]').content;
                const RUTE = @json($ruteJs);

                async function kirim(url, method, payload = {}) {
                    const respons = await fetch(url, {
                        method,
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify(payload)
                    });
                    const data = await respons.json().catch(() => ({}));
                    if (respons.ok) {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1300, showConfirmButton: false })
                            .then(() => window.location.reload());
                    } else {
                        Swal.fire('Gagal', data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Terjadi kesalahan'), 'error');
                    }
                }

                document.addEventListener('click', function(e) {
                    const blok = e.target.closest('.realisasi');
                    const url = blok ? RUTE.realisasi.replace('__RA__', blok.dataset.ra) : null;

                    if (e.target.closest('.tombol-sunting-realisasi') || e.target.closest('.tombol-batal-realisasi')) {
                        blok.querySelector('.form-sunting').classList.toggle('d-none');
                        blok.querySelector('.teks-realisasi').classList.toggle('d-none');
                    } else if (e.target.closest('.tombol-simpan-realisasi')) {
                        kirim(url, 'PUT', { teks_realisasi: blok.querySelector('textarea').value });
                    } else if (e.target.closest('.tombol-reset-realisasi')) {
                        kirim(url, 'DELETE');
                    } else if (e.target.closest('.tombol-cabut-link')) {
                        const id = e.target.closest('.tombol-cabut-link').dataset.link;
                        Swal.fire({
                            title: 'Cabut link bukti dukung?',
                            text: 'Link lama tidak bisa dibuka lagi. Link baru dibuat otomatis saat laporan dibuka kembali.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Cabut',
                            cancelButtonText: 'Batal'
                        }).then(r => r.isConfirmed && kirim(RUTE.cabut.replace('__LINK__', id), 'POST'));
                    }
                });
            })();
        </script>
    @endpush
@endif

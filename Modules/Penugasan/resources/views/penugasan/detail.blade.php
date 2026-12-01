@extends('layouts.main')

@php
    $warnaKategori = match ($penugasan->kategoriKinerja()) {
        'rhk_utama' => 'bg-primary-subtle text-primary-emphasis',
        'rhk_tambahan' => 'bg-info-subtle text-info-emphasis',
        'belum_terkait' => 'bg-warning-subtle text-warning-emphasis',
        default => 'bg-secondary-subtle text-secondary-emphasis',
    };
    $perluPilihRencanaAksiSaatTerima = $penugasan->wajibRencanaAksi() && $penugasan->rencana_aksi_id === null;
    $perluRencanaAksiSaatSetuju = $penugasan->wajibRencanaAksi();
    $deadlineBerubah = $penugasan->deadline_terbaru && $penugasan->tanggal_selesai && ! $penugasan->deadline_terbaru->equalTo($penugasan->tanggal_selesai);

    $warnaStatus = match ($penugasan->status) {
        'pending' => 'bg-secondary',
        'proses' => 'bg-primary',
        'revisi' => 'bg-warning text-dark',
        'terlambat' => 'bg-danger',
        'selesai' => $penugasan->realisasi_persen === null ? 'bg-info text-dark' : 'bg-success',
        'ditolak' => 'bg-dark',
        default => 'bg-secondary',
    };
    $warnaBorder = match ($penugasan->status) {
        'pending' => 'border-secondary',
        'proses' => 'border-primary',
        'revisi' => 'border-warning',
        'terlambat' => 'border-danger',
        'selesai' => $penugasan->realisasi_persen === null ? 'border-info' : 'border-success',
        'ditolak' => 'border-dark',
        default => 'border-secondary',
    };
    $labelStatus = $penugasan->status === 'selesai' && $penugasan->realisasi_persen === null
        ? 'Menunggu Nilai'
        : ucfirst($penugasan->status);

    // Tugas yang sudah Selesai selalu 100% progress (aturan E6) — pengaman tampilan untuk
    // data lama, akar masalahnya sudah diperbaiki di PenugasanActionService::submit().
    // Cast ke float supaya nol di belakang koma dari kolom decimal (mis. "70.00") tidak ikut tampil.
    $progressTampil = $penugasan->status === 'selesai' ? 100 : (float) $penugasan->progress_persen;

    $isPegawai = auth()->id() === $penugasan->pegawai_id;
    $bukanKoordinatorGrupKolektif = $penugasan->mode_grup === 'kolektif' && ! $penugasan->is_koordinator;
    $pengajuanMenunggu = $penugasan->perpanjanganWaktu->firstWhere('status', 'menunggu');

    // Gabungkan progress harian + histori revisi jadi satu timeline, urut waktu terbaru dulu.
    // Pakai collect() eksplisit (bukan langsung ->map() di atas Eloquent Collection) supaya hasil map
    // selalu jadi base Collection: ketika salah satu relasi kosong, override map() Eloquent Collection
    // gagal mendeteksi hasil non-Model (vacuously false pada collection kosong) dan tetap Eloquent
    // Collection, sehingga ->merge() berikutnya memanggil getKey() pada array biasa dan error.
    $timeline = collect($penugasan->progress)->map(fn ($p) => [
        'waktu' => $p->tanggal,
        'tipe' => 'progress',
        'item' => $p,
    ])->merge(collect($penugasan->historyRevisi)->map(fn ($r) => [
        'waktu' => $r->tanggal_revisi,
        'tipe' => 'revisi',
        'item' => $r,
    ]))->sortByDesc('waktu');
@endphp

@section('main')
    <div class="penugasan-detail-page">
        <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h1>Detail Penugasan</h1>
                <nav>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('penugasan.tugas-saya') }}">Penugasan Pegawai</a></li>
                        <li class="breadcrumb-item active">{{ Str::limit($penugasan->nama_tugas, 40) }}</li>
                    </ol>
                </nav>
            </div>
            <a href="{{ route('penugasan.tugas-saya') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <section class="section">
            <div class="row">
                <!-- ===================== KOLOM KIRI: Info utama & aksi ===================== -->
                <div class="col-lg-8">
                    <!-- Header -->
                    <div class="card shadow-sm border-start border-4 {{ $warnaBorder }} mb-3 py-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <span class="badge bg-info bg-opacity-10 text-info">
                                            <i class="bi {{ $penugasan->jenis === 'pokok' ? 'bi-bookmark-star' : 'bi-bookmark-plus' }} me-1"></i>
                                            {{ $penugasan->jenis === 'pokok' ? 'Tugas Pokok' : 'Tugas Tambahan' }}
                                        </span>
                                        @if ($penugasan->is_mandiri)
                                            <span class="badge bg-secondary bg-opacity-25 text-body"><i class="bi bi-person-check me-1"></i>Mandiri</span>
                                        @endif
                                        @if ($penugasan->mode_grup)
                                            <span class="badge bg-secondary bg-opacity-25 text-body">
                                                <i class="bi bi-people me-1"></i>{{ $penugasan->mode_grup === 'kolektif' ? 'Kolektif' : 'Per Orang' }}{{ $penugasan->is_koordinator ? ' (Koordinator)' : '' }}
                                            </span>
                                        @endif
                                        <span class="badge {{ $warnaKategori }}">
                                            <i class="bi bi-diagram-3 me-1"></i>{{ $penugasan->kategoriKinerjaLabel() }}
                                        </span>
                                        @if ($penugasan->ketepatan_waktu)
                                            <span class="badge {{ $penugasan->ketepatan_waktu->value === 'terlambat' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis' }}">
                                                <i class="bi bi-stopwatch me-1"></i>{{ $penugasan->ketepatan_waktu->label() }}{{ $penugasan->lamaTerlambatLabel() ? ' · '.$penugasan->lamaTerlambatLabel() : '' }}
                                            </span>
                                        @endif
                                    </div>
                                    <h4 class="fw-bold mb-0">{{ $penugasan->nama_tugas }}</h4>
                                </div>
                                <span class="badge {{ $warnaStatus }} fs-6 px-3 py-2" id="statusBadge">{{ $labelStatus }}</span>
                            </div>

                            @if ($penugasan->deskripsi)
                                <p class="text-muted mb-0">{{ $penugasan->deskripsi }}</p>
                            @endif

                            @if ($penugasan->status === 'ditolak' && $penugasan->alasan_reject)
                                <div class="alert alert-dark mt-3 mb-0 py-2">
                                    <small class="text-muted d-block mb-1"><i class="bi bi-info-circle me-1"></i>Alasan Ditolak</small>
                                    {{ $penugasan->alasan_reject }}
                                </div>
                                @if ($penugasan->masihBisaBatalkanPenolakan())
                                    <div class="alert alert-warning mt-2 mb-0 py-2">
                                        <i class="bi bi-hourglass-split me-1"></i>Tugas ini akan dihapus otomatis pada
                                        <strong>{{ $penugasan->ditolak_pada->addHours(\Modules\Penugasan\Models\Penugasan::MASA_TENGGANG_PENOLAKAN_JAM)->format('d M Y, H:i') }}</strong>
                                        kecuali penolakan dibatalkan.
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>

                    <!-- Aksi Kontekstual -->
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body">
                            <h6 class="card-title text-uppercase text-muted mb-3"><i class="bi bi-lightning-charge me-1"></i>Aksi</h6>
                            <div class="d-flex flex-wrap gap-2">
                                @if ($izin['terima'] && ! $bukanKoordinatorGrupKolektif)
                                    <button class="btn btn-success btn-sm" @if ($perluPilihRencanaAksiSaatTerima) data-bs-toggle="modal" data-bs-target="#terimaModal" @else onclick="aksiSederhana('terima', 'Penugasan diterima')" @endif>
                                        <i class="bi bi-check-circle me-1"></i>Terima Tugas
                                    </button>
                                @endif
                                @if ($izin['tolak'] && ! $bukanKoordinatorGrupKolektif)
                                    <button class="btn btn-outline-danger btn-sm" onclick="tolakTugas()">
                                        <i class="bi bi-x-circle me-1"></i>Tolak Tugas
                                    </button>
                                @endif
                                @if ($izin['batalkanPenolakan'] && ! $bukanKoordinatorGrupKolektif)
                                    <button class="btn btn-outline-success btn-sm" onclick="batalkanPenolakan()">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Batalkan Penolakan
                                    </button>
                                @endif
                                @if ($isPegawai && in_array($penugasan->status, ['proses', 'revisi', 'terlambat']) && ! $bukanKoordinatorGrupKolektif)
                                    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#progressModal">
                                        <i class="bi bi-graph-up me-1"></i>Catat Progress
                                    </button>
                                @endif
                                @if ($izin['uploadEviden'] && ! $bukanKoordinatorGrupKolektif)
                                    <a href="{{ route('penugasan.form-upload-bukti', $penugasan->id) }}" class="btn btn-primary btn-sm">
                                        <i class="bi bi-cloud-upload me-1"></i>Tambah Bukti Dukung
                                    </a>
                                @endif
                                @if ($izin['ajukanPerpanjangan'] && ! $bukanKoordinatorGrupKolektif)
                                    <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#perpanjanganModal">
                                        <i class="bi bi-clock-history me-1"></i>Ajukan Perpanjangan
                                    </button>
                                @endif
                                @if ($izin['submit'] && ! $bukanKoordinatorGrupKolektif)
                                    <button class="btn btn-success btn-sm" @if ($penugasan->target_value !== null) data-bs-toggle="modal" data-bs-target="#submitModal" @else onclick="ajukanSelesai()" @endif>
                                        <i class="bi bi-send-check me-1"></i>Selesaikan Tugas
                                    </button>
                                @endif
                                @if ($izin['approveMandiri'])
                                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#approveMandiriModal">
                                        <i class="bi bi-check-circle me-1"></i>Setujui Tugas Mandiri
                                    </button>
                                @endif
                                @if ($izin['rejectMandiri'])
                                    <button class="btn btn-outline-danger btn-sm" onclick="rejectMandiri()">
                                        <i class="bi bi-x-circle me-1"></i>Tolak Tugas Mandiri
                                    </button>
                                @endif
                                @if ($izin['putuskanPerpanjangan'] && $pengajuanMenunggu)
                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#putuskanPerpanjanganModal">
                                        <i class="bi bi-hourglass-split me-1"></i>Putuskan Perpanjangan
                                    </button>
                                @endif
                                @if ($izin['revisi'])
                                    <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#revisiModal">
                                        <i class="bi bi-arrow-repeat me-1"></i>Berikan Revisi
                                    </button>
                                @endif
                                @if ($izin['nilai'])
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#nilaiModal">
                                        <i class="bi bi-star me-1"></i>Beri Penilaian
                                    </button>
                                @endif
                                @if ($penugasan->is_mandiri && $penugasan->status === 'ditolak' && $izin['update'])
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#ubahAjukanUlangModal">
                                        <i class="bi bi-pencil me-1"></i>Ubah &amp; Ajukan Ulang
                                    </button>
                                @endif
                                @if ($penugasan->is_mandiri && $penugasan->status === 'ditolak' && $izin['delete'])
                                    <button class="btn btn-outline-danger btn-sm" onclick="hapusTugas()">
                                        <i class="bi bi-trash me-1"></i>Hapus
                                    </button>
                                @endif
                                @if (!$izin['terima'] && !$izin['tolak'] && !$izin['submit'] && $penugasan->status === 'pending' && $penugasan->is_mandiri)
                                    <span class="text-muted small align-self-center"><i class="bi bi-hourglass-split me-1"></i>Menunggu persetujuan atasan</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan -->
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header bg-white">
                            <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-card-checklist me-2 text-primary"></i>Ringkasan</h6>
                        </div>
                        <div class="card-body pt-2">
                            <div class="row g-3">
                                <div class="col-md-4 info-tile">
                                    <div class="info-tile-icon"><i class="bi bi-person"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Pegawai</small>
                                        <div class="fw-semibold">{{ $penugasan->pegawai->nama }}</div>
                                    </div>
                                </div>
                                <div class="col-md-4 info-tile">
                                    <div class="info-tile-icon"><i class="bi bi-person-badge"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Pemberi Tugas</small>
                                        <div class="fw-semibold">{{ $penugasan->pemberiTugas->nama ?? 'Mandiri' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-4 info-tile">
                                    <div class="info-tile-icon"><i class="bi bi-stopwatch"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Ketepatan Waktu</small>
                                        @if ($penugasan->ketepatan_waktu)
                                            <div class="fw-semibold {{ $penugasan->ketepatan_waktu->value === 'terlambat' ? 'text-danger-emphasis' : 'text-success-emphasis' }}">
                                                {{ $penugasan->ketepatan_waktu->label() }}
                                            </div>
                                            @if ($penugasan->lamaTerlambatLabel())
                                                <small class="text-muted">Lewat {{ $penugasan->lamaTerlambatLabel() }} ({{ $penugasan->hari_terlambat }} hari)</small>
                                            @endif
                                        @else
                                            <div class="text-muted small">Dihitung saat diajukan Selesai</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-4 info-tile">
                                    <div class="info-tile-icon"><i class="bi bi-calendar-event"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Tanggal Mulai</small>
                                        <div class="fw-semibold">{{ $penugasan->tanggal_mulai->format('d M Y') }}</div>
                                    </div>
                                </div>
                                <div class="col-md-4 info-tile">
                                    <div class="info-tile-icon"><i class="bi bi-calendar-check"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Deadline</small>
                                        <div class="fw-semibold">
                                            {{ $penugasan->deadlineLabel() }}
                                            @if ($deadlineBerubah)
                                                <span class="badge bg-warning-subtle text-warning-emphasis">
                                                    Diperbarui dari {{ \Modules\Penugasan\Models\Penugasan::formatDeadline($penugasan->tanggal_selesai) }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @if ($penugasan->target_value)
                                    <div class="col-md-4 info-tile">
                                        <div class="info-tile-icon"><i class="bi bi-bullseye"></i></div>
                                        <div>
                                            <small class="text-muted d-block">{{ $penugasan->capaian_kuantitas !== null ? 'Capaian / Target' : 'Target' }}</small>
                                            <div class="fw-semibold">
                                                @if ($penugasan->capaian_kuantitas !== null)
                                                    {{ (float) $penugasan->capaian_kuantitas }} /
                                                @endif
                                                {{ (float) $penugasan->target_value }} {{ $penugasan->satuan }}
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <div class="col-md-4 info-tile">
                                    <div class="info-tile-icon"><i class="bi bi-speedometer2"></i></div>
                                    <div class="flex-grow-1">
                                        <small class="text-muted d-block">Progress</small>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar" role="progressbar" style="width: {{ $progressTampil }}%"></div>
                                            </div>
                                            <span class="fw-semibold small">{{ $progressTampil }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @include('penugasan::penugasan.partials.detail-kaitan-kinerja')
                    @include('penugasan::penugasan.partials.detail-lampiran')

                    <!-- Penilaian -->
                    @if ($penugasan->status === 'selesai')
                        <div class="card shadow-sm border-0 mb-3">
                            <div class="card-header bg-white">
                                <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-star me-2 text-primary"></i>Penilaian</h6>
                            </div>
                            <div class="card-body pt-2">
                                @if ($penugasan->realisasi_persen === null)
                                    <p class="text-muted mb-0"><i class="bi bi-hourglass-split me-1"></i>Belum dinilai oleh pemberi tugas.</p>
                                @else
                                    <div class="row g-3">
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Realisasi</small>
                                            <div class="fw-semibold">{{ (float) $penugasan->realisasi_persen }}%</div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Nilai Awal</small>
                                            <div class="fw-semibold">{{ $penugasan->nilai_awal }}</div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Potongan Terlambat</small>
                                            <div class="fw-semibold">{{ (float) $penugasan->persentase_terlambat }}%</div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Nilai Akhir</small>
                                            <div class="fw-bold text-success fs-5">{{ $penugasan->nilai_akhir }}</div>
                                        </div>
                                    </div>
                                    @if ($penugasan->catatan_validasi)
                                        <div class="alert alert-success mt-3 mb-0">
                                            <small class="text-muted d-block mb-1">Catatan ({{ $penugasan->validator->nama ?? '-' }})</small>
                                            {{ $penugasan->catatan_validasi }}
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <!-- ===================== KOLOM KANAN: Progress, Evidence, Anggota Grup ===================== -->
                <div class="col-lg-4">
                    <!-- Progress & Timeline -->
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header bg-white d-flex align-items-center justify-content-between">
                            <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Progress &amp; Timeline</h6>
                            <span class="badge bg-secondary bg-opacity-50 text-body">{{ $timeline->count() }}</span>
                        </div>
                        <div class="card-body pt-2">
                            @forelse ($timeline as $entri)
                                <div class="timeline-item">
                                    <div class="timeline-marker {{ $entri['tipe'] === 'progress' ? 'bg-primary' : 'bg-warning' }}">
                                        <i class="bi {{ $entri['tipe'] === 'progress' ? 'bi-graph-up' : 'bi-arrow-repeat' }}"></i>
                                    </div>
                                    <div class="timeline-content">
                                        @if ($entri['tipe'] === 'progress')
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <div class="fw-semibold">{{ $entri['item']->deskripsi_kegiatan }}</div>
                                                <span class="badge bg-primary flex-shrink-0">{{ (float) $entri['item']->progress_persen }}%</span>
                                            </div>
                                            @if ($entri['item']->kendala)
                                                <small class="text-danger d-block">Kendala: {{ $entri['item']->kendala }}</small>
                                            @endif
                                            <small class="text-muted">{{ $entri['item']->tanggal->format('d M Y') }}</small>
                                        @else
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <strong>Revisi ke-{{ $entri['item']->revisi_ke }}</strong>
                                                <small class="text-muted flex-shrink-0">{{ optional($entri['item']->tanggal_revisi)->format('d M Y') }}</small>
                                            </div>
                                            <p class="mb-1 small">{{ $entri['item']->catatan_revisi }}</p>
                                            <small class="text-muted">
                                                Oleh: {{ $entri['item']->direvisiOleh->nama ?? '-' }} •
                                                Deadline baru: {{ \Modules\Penugasan\Models\Penugasan::formatDeadline($entri['item']->deadline_revisi) }}
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0 small">Belum ada catatan progress atau revisi.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- Evidence -->
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header bg-white d-flex align-items-center justify-content-between">
                            <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-paperclip me-2 text-primary"></i>Bukti Dukung &amp; Perpanjangan</h6>
                            <span class="badge bg-secondary bg-opacity-50 text-body">{{ $penugasan->buktiDukung->count() }}</span>
                        </div>
                        <div class="card-body pt-2">
                            <h6 class="small text-muted text-uppercase mb-2">Bukti Dukung</h6>
                            @forelse ($penugasan->buktiDukung as $bukti)
                                <div class="d-flex align-items-center justify-content-between file-item px-2 py-2 rounded-2 gap-2">
                                    <div class="d-flex align-items-center gap-2 text-truncate">
                                        <i class="bi {{ $bukti->isLink() ? 'bi-link-45deg' : 'bi-file-earmark-text' }} text-primary fs-5"></i>
                                        <span class="small text-truncate">{{ $bukti->labelTampil() }}</span>
                                        @if ($bukti->is_internal)
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis" title="Tidak ditampilkan di link bukti dukung">Internal</span>
                                        @endif
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        @if ($bukti->isLink())
                                            <a href="{{ $bukti->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary" title="Buka link">
                                                <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                        @elseif ($bukti->file)
                                            <button type="button" class="btn btn-sm btn-outline-primary" title="Preview"
                                                onclick="bukaPreviewEviden({{ Js::from($bukti->file->original_name) }}, {{ Js::from(route('terminaldata.filesData.serve', $bukti->file->id)) }}, {{ Js::from(route('terminaldata.filesData.download', $bukti->file->id)) }}, {{ $bukti->file->isImage() ? 'true' : 'false' }}, {{ $bukti->file->isPdf() ? 'true' : 'false' }})">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <a href="{{ route('terminaldata.filesData.download', $bukti->file->id) }}" class="btn btn-sm btn-outline-secondary" title="Download">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted small">Belum ada bukti dukung.</p>
                            @endforelse

                            @if ($penugasan->perpanjanganWaktu->isNotEmpty())
                                <h6 class="small text-muted text-uppercase mt-4 mb-2">Riwayat Perpanjangan Waktu</h6>
                                @foreach ($penugasan->perpanjanganWaktu as $pengajuan)
                                    @php
                                        $warnaPengajuan = match ($pengajuan->status) {
                                            'disetujui' => 'bg-success',
                                            'ditolak' => 'bg-dark',
                                            default => 'bg-warning text-dark',
                                        };
                                    @endphp
                                    <div class="border rounded-3 px-3 py-2 mb-2">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <strong class="small">Pengajuan ke-{{ $pengajuan->ke_berapa }}</strong>
                                            <span class="badge {{ $warnaPengajuan }}">{{ ucfirst($pengajuan->status) }}</span>
                                        </div>
                                        <small class="text-muted d-block">
                                            Minta sampai {{ \Modules\Penugasan\Models\Penugasan::formatDeadline($pengajuan->deadline_diminta) }}
                                            @if ($pengajuan->deadline_disetujui)
                                                → disetujui sampai {{ \Modules\Penugasan\Models\Penugasan::formatDeadline($pengajuan->deadline_disetujui) }}
                                            @endif
                                        </small>
                                        <p class="small mb-0 mt-1">{{ $pengajuan->alasan_pengajuan }}</p>
                                        @if ($pengajuan->catatan_atasan)
                                            <div class="border-top mt-2 pt-2">
                                                <small class="text-muted d-block mb-1">Catatan Atasan</small>
                                                <p class="small mb-0">{{ $pengajuan->catatan_atasan }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    @if ($penugasan->mode_grup && $penugasan->grupAnggota->isNotEmpty())
                        <div class="card shadow-sm border-0 mb-3">
                            <div class="card-header bg-white">
                                <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-people me-2 text-primary"></i>Anggota Tim</h6>
                            </div>
                            <div class="card-body">
                                @foreach ($penugasan->grupAnggota as $anggota)
                                    <div class="d-flex justify-content-between align-items-center anggota-item px-2 py-2 rounded-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-circle-sm bg-primary bg-opacity-10 text-primary">
                                                {{ strtoupper(substr($anggota->pegawai->nama ?? '-', 0, 2)) }}
                                            </div>
                                            <div>
                                                <div class="small fw-semibold">{{ $anggota->pegawai->nama ?? '-' }}</div>
                                                @if ($anggota->is_koordinator)
                                                    <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size: 0.65rem;">Koordinator</span>
                                                @endif
                                            </div>
                                        </div>
                                        @if (auth()->id() === $anggota->pemberi_tugas_id)
                                            <a href="{{ route('penugasan.show', $anggota->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <!-- Modal Preview Dokumen Eviden -->
    <div class="modal fade" id="previewEvidenModal" tabindex="-1" aria-labelledby="previewEvidenModalLabel">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-truncate" id="previewEvidenModalLabel">Preview Dokumen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center" id="previewEvidenBody" style="min-height: 300px;"></div>
                <div class="modal-footer">
                    <a href="#" id="previewEvidenDownload" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-download me-1"></i>Download
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Catat Progress -->
    <div class="modal fade" id="progressModal" tabindex="-1" aria-labelledby="progressModalLabel">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="progressModalLabel"><i class="bi bi-graph-up me-2"></i>Catat Progress</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Progress (%) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="progressPersen" min="0" max="100" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi Kegiatan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="deskripsiKegiatan" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kendala (opsional)</label>
                        <textarea class="form-control" id="kendala" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" onclick="simpanProgress()">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ajukan Perpanjangan -->
    <div class="modal fade" id="perpanjanganModal" tabindex="-1" aria-labelledby="perpanjanganModalLabel">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="perpanjanganModalLabel"><i class="bi bi-clock-history me-2"></i>Ajukan Perpanjangan Waktu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Pengajuan disetujui sejauh ini: {{ $penugasan->perpanjanganWaktu->where('status', 'disetujui')->count() }} dari maks. 3x.
                    </p>
                    <p class="small mb-2">Deadline saat ini: <strong>{{ $penugasan->deadlineLabel() }}</strong></p>
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label">Deadline Baru yang Diminta <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="deadlineDiminta" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label">Jam <span class="text-muted small">(opsional)</span></label>
                            <input type="time" class="form-control" id="jamDiminta" placeholder="23:59">
                        </div>
                        <div class="form-text">Tanpa jam berarti 23.59 WIT.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alasan Pengajuan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="alasanPengajuan" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-warning" onclick="ajukanPerpanjangan()">Kirim Pengajuan</button>
                </div>
            </div>
        </div>
    </div>

    @if ($izin['putuskanPerpanjangan'] && $pengajuanMenunggu)
        <!-- Modal Putuskan Perpanjangan -->
        <div class="modal fade" id="putuskanPerpanjanganModal" tabindex="-1" aria-labelledby="putuskanPerpanjanganModalLabel">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="putuskanPerpanjanganModalLabel"><i class="bi bi-hourglass-split me-2"></i>Putuskan Perpanjangan Waktu</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small">
                            {{ $penugasan->pegawai->nama }} meminta perpanjangan sampai
                            <strong>{{ \Modules\Penugasan\Models\Penugasan::formatDeadline($pengajuanMenunggu->deadline_diminta) }}</strong>.
                        </p>
                        <p class="small text-muted">{{ $pengajuanMenunggu->alasan_pengajuan }}</p>
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label">Deadline yang Disetujui <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="deadlineDisetujui"
                                    value="{{ optional($pengajuanMenunggu->deadline_diminta)->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-5">
                                <label class="form-label">Jam</label>
                                <input type="time" class="form-control" id="jamDisetujui"
                                    value="{{ optional($pengajuanMenunggu->deadline_diminta)->format('H:i') }}">
                            </div>
                            <small class="text-muted">Boleh diubah berbeda dari yang diminta pegawai. Tanpa jam berarti 23.59 WIT.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catatan (opsional)</label>
                            <textarea class="form-control" id="catatanAtasanPerpanjangan" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-danger" onclick="putuskanPerpanjangan(false)">Tolak</button>
                        <button type="button" class="btn btn-success" onclick="putuskanPerpanjangan(true)">Setujui</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($izin['revisi'])
        <!-- Modal Berikan Revisi -->
        <div class="modal fade" id="revisiModal" tabindex="-1" aria-labelledby="revisiModalLabel">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="revisiModalLabel"><i class="bi bi-arrow-repeat me-2"></i>Berikan Revisi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Catatan Revisi <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="catatanRevisi" rows="3" required></textarea>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label">Deadline Baru <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="deadlineBaruRevisi" required>
                            </div>
                            <div class="col-5">
                                <label class="form-label">Jam <span class="text-muted small">(opsional)</span></label>
                                <input type="time" class="form-control" id="jamBaruRevisi">
                            </div>
                            <small class="text-muted">Tanpa jam berarti 23.59 WIT. Bila revisi diajukan melewati deadline ini, tugas tercatat Terlambat.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-warning" onclick="simpanRevisi()">Kirim Revisi</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($izin['nilai'])
        <!-- Modal Beri Penilaian -->
        <div class="modal fade" id="nilaiModal" tabindex="-1" aria-labelledby="nilaiModalLabel">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="nilaiModalLabel"><i class="bi bi-star me-2"></i>Beri Penilaian</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if ($penugasan->bobot_persen === null)
                            <div class="mb-3">
                                <label class="form-label">Bobot (%) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="nilaiBobot" min="0" max="100" step="0.01" required>
                                <small class="text-muted">Bobot belum pernah diisi — wajib diisi sekarang.</small>
                            </div>
                        @else
                            <p class="small text-muted">Bobot tugas (data lama): <strong>{{ (float) $penugasan->bobot_persen }}%</strong></p>
                        @endif
                        <div class="mb-3">
                            <label class="form-label">Realisasi (%) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="nilaiRealisasi" min="0" max="100" step="0.01" required>
                        </div>
                        <div class="alert alert-info d-none" id="previewNilaiAlert">
                            Potongan terlambat: <strong id="previewTerlambat">-</strong>% —
                            Nilai Akhir: <strong id="previewNilaiAkhir">-</strong>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catatan Validasi</label>
                            <textarea class="form-control" id="catatanValidasi" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" onclick="simpanNilai()">Simpan Penilaian</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($izin['submit'] && $penugasan->target_value !== null)
        <!-- Modal Ajukan Selesai dengan capaian kuantitas (FR-3.4) -->
        <div class="modal fade" id="submitModal" tabindex="-1" aria-labelledby="submitModalLabel">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="submitModalLabel"><i class="bi bi-send-check me-2"></i>Ajukan Selesai</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-2">Target tugas: <strong>{{ (float) $penugasan->target_value }} {{ $penugasan->satuan }}</strong>. Bukti dukung terlampir: {{ $penugasan->buktiDukung->count() }}.</p>
                        <label class="form-label" for="capaianKuantitas">Capaian <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="capaianKuantitas" min="0" step="0.01" required>
                            <span class="input-group-text">{{ $penugasan->satuan ?: 'satuan' }}</span>
                        </div>
                        <div class="form-text">Waktu pengajuan dicatat untuk menentukan Tepat Waktu atau Terlambat (deadline {{ $penugasan->deadlineLabel() }}).</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success" onclick="ajukanSelesai(document.getElementById('capaianKuantitas').value)">Ajukan Selesai</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($izin['terima'] && $perluPilihRencanaAksiSaatTerima)
        <!-- Modal Terima dengan pilihan rencana aksi (FR-2.3) -->
        <div class="modal fade" id="terimaModal" tabindex="-1" aria-labelledby="terimaModalLabel">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="terimaModalLabel"><i class="bi bi-check-circle me-2"></i>Terima Tugas</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">Tugas pokok wajib dikaitkan ke salah satu rencana aksi Anda pada bulan deadline ({{ $penugasan->deadlineLabel() }}).</p>
                        <label class="form-label">Rencana Aksi <span class="text-danger">*</span></label>
                        <select class="form-select pilih-rencana-aksi" id="terimaRencanaAksi"></select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success" onclick="terimaDenganRencanaAksi()">Terima Tugas</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($izin['approveMandiri'])
        <!-- Modal Setujui Tugas Mandiri -->
        <div class="modal fade" id="approveMandiriModal" tabindex="-1" aria-labelledby="approveMandiriModalLabel">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="approveMandiriModalLabel"><i class="bi bi-check-circle me-2"></i>Setujui Tugas Mandiri</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">Anda bisa menyesuaikan deadline dan kaitan rencana aksi sebelum menyetujui.</p>
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label">Deadline</label>
                                <input type="date" class="form-control" id="approveDeadline" value="{{ optional($penugasan->deadline_terbaru)->format('Y-m-d') }}">
                            </div>
                            <div class="col-5">
                                <label class="form-label">Jam</label>
                                <input type="time" class="form-control" id="approveJam" value="{{ optional($penugasan->deadline_terbaru)->format('H:i') }}">
                            </div>
                        </div>
                        @if ($penugasan->pegawai->isAsn())
                            <div class="mb-1">
                                <label class="form-label">Rencana Aksi Pegawai{!! $perluRencanaAksiSaatSetuju ? ' <span class="text-danger">*</span>' : '' !!}</label>
                                <select class="form-select pilih-rencana-aksi" id="approveRencanaAksi" data-terpilih="{{ $penugasan->rencana_aksi_id }}"
                                    data-tanggal-dari="approveDeadline"></select>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success" onclick="approveMandiri()">Setujui</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($penugasan->is_mandiri && $penugasan->status === 'ditolak' && $izin['update'])
        <!-- Modal Ubah & Ajukan Ulang -->
        <div class="modal fade" id="ubahAjukanUlangModal" tabindex="-1" aria-labelledby="ubahAjukanUlangModalLabel">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ubahAjukanUlangModalLabel"><i class="bi bi-pencil me-2"></i>Ubah &amp; Ajukan Ulang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Tugas <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="ubahNamaTugas" value="{{ $penugasan->nama_tugas }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="ubahDeskripsi" rows="3" required>{{ $penugasan->deskripsi }}</textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Deadline</label>
                                <input type="date" class="form-control" id="ubahTanggalSelesai"
                                    value="{{ $penugasan->tanggal_selesai->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jam</label>
                                <input type="time" class="form-control" id="ubahJamSelesai"
                                    value="{{ $penugasan->tanggal_selesai->format('H:i') }}">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" onclick="ubahAjukanUlang()">Ajukan Ulang</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @push('styles')
        <style>
            /* Konsistensi tipografi/tombol dengan halaman Penugasan Pegawai */
            .penugasan-detail-page {
                font-size: 0.925rem;
            }

            .penugasan-detail-page .pagetitle h1 {
                font-size: 1.6rem;
            }

            .penugasan-detail-page .btn {
                font-size: 0.825rem;
            }

            .penugasan-detail-page .badge {
                font-weight: 600;
            }

            .penugasan-detail-page .card-header {
                font-weight: 600;
            }

            /* Ringkasan info tiles */
            .info-tile {
                display: flex;
                align-items: flex-start;
                gap: 0.65rem;
            }

            .info-tile-icon {
                flex-shrink: 0;
                width: 34px;
                height: 34px;
                border-radius: 8px;
                background: rgba(65, 84, 241, 0.08);
                color: #4154f1;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.95rem;
            }

            /* Timeline */
            .timeline-item {
                position: relative;
                padding-left: 2.5rem;
                padding-bottom: 1.25rem;
            }

            .timeline-item:not(:last-child)::before {
                content: '';
                position: absolute;
                left: 15px;
                top: 32px;
                bottom: 0;
                width: 2px;
                background-color: #e9ecef;
            }

            .timeline-marker {
                position: absolute;
                left: 0;
                top: 0;
                width: 32px;
                height: 32px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #fff;
                font-size: 0.85rem;
            }

            .timeline-content {
                background: #f8f9fb;
                border-radius: 0.5rem;
                padding: 0.6rem 0.85rem;
            }

            /* File & anggota list hover */
            .file-item:hover,
            .anggota-item:hover {
                background-color: #f8f9fa;
            }

            .avatar-circle-sm {
                width: 32px;
                height: 32px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.7rem;
                font-weight: 700;
                flex-shrink: 0;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const penugasanId = '{{ $penugasan->id }}';

            function reloadWithMessage(message) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => window.location.reload());
            }

            function showError(message) {
                Swal.fire('Gagal', message || 'Terjadi kesalahan', 'error');
            }

            // Input type="number" masih meloloskan karakter huruf seperti "e"/"E" (notasi ilmiah) di
            // beberapa browser — bersihkan setiap ketikan supaya cuma angka & satu titik desimal yang tersisa.
            function bersihkanInputAngka(input) {
                input.addEventListener('input', function() {
                    let value = this.value.replace(/[^0-9.]/g, '');
                    const bagian = value.split('.');
                    if (bagian.length > 2) {
                        value = bagian[0] + '.' + bagian.slice(1).join('');
                    }
                    this.value = value;
                });
            }
            ['progressPersen', 'bobotInput', 'nilaiBobot', 'nilaiRealisasi'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    bersihkanInputAngka(el);
                }
            });

            function bukaPreviewEviden(nama, urlServe, urlDownload, isImage, isPdf) {
                document.getElementById('previewEvidenModalLabel').textContent = nama;
                document.getElementById('previewEvidenDownload').href = urlDownload;
                const body = document.getElementById('previewEvidenBody');

                if (isImage) {
                    body.innerHTML = `<img src="${urlServe}" class="img-fluid rounded" alt="${nama}">`;
                } else if (isPdf) {
                    body.innerHTML = `<iframe src="${urlServe}" style="width:100%;height:75vh;border:0"></iframe>`;
                } else {
                    body.innerHTML = `
                        <div class="py-5">
                            <i class="bi bi-file-earmark-text fs-1 text-muted d-block mb-2"></i>
                            <p class="text-muted mb-0">Preview tidak tersedia untuk tipe file ini.<br>Silakan download untuk membukanya.</p>
                        </div>`;
                }

                new bootstrap.Modal(document.getElementById('previewEvidenModal')).show();
            }

            function postJson(url, payload = {}) {
                return fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(r => r.json());
            }

            function aksiSederhana(aksi, pesanSukses) {
                postJson(`{{ url('/penugasan') }}/${penugasanId}/${aksi}`)
                    .then(data => data.success ? reloadWithMessage(data.message || pesanSukses) : showError(data.message));
            }

            function ajukanSelesai(capaian = null) {
                if (capaian !== null && capaian === '') {
                    showError('Isi capaian kuantitas terlebih dahulu.');
                    return;
                }
                const kirim = () => postJson(`{{ url('/penugasan') }}/${penugasanId}/submit`, capaian === null ? {} : { capaian_kuantitas: capaian })
                    .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                if (capaian !== null) {
                    kirim();
                    return;
                }
                Swal.fire({
                    title: 'Ajukan Selesai?',
                    text: 'Waktu pengajuan dicatat untuk menentukan Tepat Waktu atau Terlambat.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ajukan',
                    cancelButtonText: 'Batal'
                }).then(result => result.isConfirmed && kirim());
            }

            function tolakTugas() {
                Swal.fire({
                    title: 'Alasan Penolakan',
                    input: 'textarea',
                    inputPlaceholder: 'Jelaskan alasan menolak tugas ini...',
                    showCancelButton: true,
                    confirmButtonText: 'Tolak Tugas',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed && result.value) {
                        postJson(`{{ url('/penugasan') }}/${penugasanId}/tolak`, {
                                alasan_penolakan: result.value
                            })
                            // Tugas tidak lagi langsung dihapus (ada masa tenggang & bisa dibatalkan),
                            // jadi cukup reload halaman yang sama, tidak perlu redirect ke Tugas Saya.
                            .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                    }
                });
            }

            function batalkanPenolakan() {
                postJson(`{{ url('/penugasan') }}/${penugasanId}/batalkan-penolakan`)
                    .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
            }

            function hapusTugas() {
                Swal.fire({
                    title: 'Hapus Penugasan?',
                    text: 'Tindakan ini tidak bisa dibatalkan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`{{ url('/penugasan') }}/${penugasanId}`, {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json'
                                }
                            })
                            .then(r => r.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Berhasil', data.message, 'success')
                                        .then(() => window.location.href = "{{ route('penugasan.tugas-saya') }}");
                                } else {
                                    showError(data.message);
                                }
                            });
                    }
                });
            }

            function simpanProgress() {
                const payload = {
                    progress_persen: document.getElementById('progressPersen').value,
                    deskripsi_kegiatan: document.getElementById('deskripsiKegiatan').value,
                    kendala: document.getElementById('kendala').value,
                };
                postJson(`{{ url('/penugasan') }}/${penugasanId}/update-progress`, payload)
                    .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
            }

            function ajukanPerpanjangan() {
                const payload = {
                    deadline_diminta: document.getElementById('deadlineDiminta').value,
                    jam_diminta: document.getElementById('jamDiminta').value,
                    alasan_pengajuan: document.getElementById('alasanPengajuan').value,
                };
                postJson(`{{ url('/penugasan') }}/${penugasanId}/perpanjangan-waktu`, payload)
                    .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
            }

            @if ($izin['putuskanPerpanjangan'] && $pengajuanMenunggu)
                function putuskanPerpanjangan(disetujui) {
                    const url =
                        `{{ url('/penugasan') }}/${penugasanId}/perpanjangan-waktu/{{ $pengajuanMenunggu->id }}/${disetujui ? 'setujui' : 'tolak'}`;
                    const payload = {
                        catatan_atasan: document.getElementById('catatanAtasanPerpanjangan').value,
                    };
                    if (disetujui) {
                        payload.deadline_disetujui = document.getElementById('deadlineDisetujui').value;
                        payload.jam_disetujui = document.getElementById('jamDisetujui').value;
                    }
                    postJson(url, payload).then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                }
            @endif

            @if ($izin['revisi'])
                function simpanRevisi() {
                    const payload = {
                        catatan_revisi: document.getElementById('catatanRevisi').value,
                        deadline_baru: document.getElementById('deadlineBaruRevisi').value,
                        jam_baru: document.getElementById('jamBaruRevisi').value,
                    };
                    postJson(`{{ url('/penugasan') }}/${penugasanId}/revisi`, payload)
                        .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                }
            @endif

            @if ($izin['nilai'])
                function hitungPreviewNilai() {
                    const bobot = document.getElementById('nilaiBobot')?.value ?? '{{ $penugasan->bobot_persen }}';
                    const realisasi = document.getElementById('nilaiRealisasi').value;
                    if (!bobot || realisasi === '') {
                        document.getElementById('previewNilaiAlert').classList.add('d-none');
                        return;
                    }

                    fetch("{{ route('penugasan.tim.preview-penilaian') }}", {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                penugasan_id: penugasanId,
                                bobot_persen: bobot,
                                realisasi_persen: realisasi
                            })
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                document.getElementById('previewTerlambat').textContent = Number(data.data.persentase_terlambat);
                                document.getElementById('previewNilaiAkhir').textContent = Number(data.data.nilai_akhir);
                                document.getElementById('previewNilaiAlert').classList.remove('d-none');
                            }
                        });
                }
                document.getElementById('nilaiRealisasi')?.addEventListener('input', function() {
                    if (this.value !== '' && Number(this.value) > 100) {
                        this.value = 100;
                    }
                    hitungPreviewNilai();
                });
                document.getElementById('nilaiBobot')?.addEventListener('input', hitungPreviewNilai);

                function simpanNilai() {
                    const realisasiInput = document.getElementById('nilaiRealisasi');
                    if (realisasiInput.value !== '' && Number(realisasiInput.value) > 100) {
                        realisasiInput.value = 100;
                    }
                    const payload = {
                        realisasi_persen: realisasiInput.value,
                        catatan_validasi: document.getElementById('catatanValidasi').value,
                    };
                    const bobotInput = document.getElementById('nilaiBobot');
                    if (bobotInput) {
                        payload.bobot_persen = bobotInput.value;
                    }
                    postJson(`{{ url('/penugasan') }}/${penugasanId}/nilai`, payload)
                        .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                }
            @endif

            @if ($izin['rejectMandiri'])
                function rejectMandiri() {
                    Swal.fire({
                        title: 'Alasan Penolakan Tugas Mandiri',
                        input: 'textarea',
                        inputPlaceholder: 'Jelaskan alasan menolak tugas mandiri ini...',
                        showCancelButton: true,
                        confirmButtonText: 'Tolak',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed && result.value) {
                            postJson(`{{ url('/penugasan') }}/${penugasanId}/reject-mandiri`, {
                                    alasan_reject: result.value
                                })
                                .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                        }
                    });
                }
            @endif

            @if ($izin['approveMandiri'])
                function approveMandiri() {
                    const payload = {
                        deadline_terbaru: document.getElementById('approveDeadline').value,
                        jam_deadline: document.getElementById('approveJam').value,
                    };
                    const pilihRencanaAksi = document.getElementById('approveRencanaAksi');
                    if (pilihRencanaAksi) {
                        payload.rencana_aksi_id = pilihRencanaAksi.value || null;
                    }
                    postJson(`{{ url('/penugasan') }}/${penugasanId}/approve-mandiri`, payload)
                        .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                }
            @endif

            @if ($izin['terima'] && $perluPilihRencanaAksiSaatTerima)
                function terimaDenganRencanaAksi() {
                    const rencanaAksiId = document.getElementById('terimaRencanaAksi').value;
                    if (!rencanaAksiId) {
                        showError('Pilih rencana aksi terlebih dahulu.');
                        return;
                    }
                    postJson(`{{ url('/penugasan') }}/${penugasanId}/terima`, { rencana_aksi_id: rencanaAksiId })
                        .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                }
            @endif

            /**
             * Isi dropdown rencana aksi pegawai penerima pada bulan deadline (FR-2.2, FR-2.3, FR-2.7).
             * Opsi difilter sesuai jenis tugas: pokok -> RHK utama, tambahan -> RHK tambahan.
             */
            const URL_RENCANA_AKSI_PEGAWAI = @json(route('kinerja.pegawai.rencana-aksi', $penugasan->pegawai_id));
            const JENIS_RHK_TUGAS = @json($penugasan->jenis === 'pokok' ? 'utama' : 'tambahan');
            const DEADLINE_TUGAS = @json(optional($penugasan->deadline_terbaru)->format('Y-m-d'));

            async function isiPilihanRencanaAksi(select) {
                const sumberTanggal = select.dataset.tanggalDari ? document.getElementById(select.dataset.tanggalDari) : null;
                const tanggal = sumberTanggal?.value || DEADLINE_TUGAS;
                const terpilih = select.dataset.terpilih || '';
                if (!tanggal) {
                    return;
                }
                const [tahun, bulan] = tanggal.split('-').map(Number);
                select.innerHTML = '<option value="">Memuat...</option>';
                let daftar = [];
                try {
                    const res = await fetch(`${URL_RENCANA_AKSI_PEGAWAI}?tahun=${tahun}&bulan=${bulan}`, { headers: { 'Accept': 'application/json' } });
                    daftar = res.ok ? (await res.json()).data : [];
                } catch (e) {
                    daftar = [];
                }
                daftar = daftar.filter(ra => ra.rhk.jenis === JENIS_RHK_TUGAS);
                const kosong = daftar.length === 0
                    ? 'Belum ada rencana aksi yang cocok di bulan ini'
                    : (JENIS_RHK_TUGAS === 'utama' ? '— Pilih rencana aksi —' : '— Tugas Lain-lain (tanpa RHK) —');
                const grup = {};
                daftar.forEach(ra => {
                    grup[ra.rhk.id] ??= { label: (ra.rhk.jenis === 'tambahan' ? 'RHK Tambahan' : 'RHK ' + ra.rhk.urutan) + ' — ' + ra.rhk.teks_rhk, item: [] };
                    grup[ra.rhk.id].item.push(ra);
                });
                const escape = t => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };
                select.innerHTML = `<option value="">${kosong}</option>` + Object.values(grup).map(g =>
                    `<optgroup label="${escape(g.label.substring(0, 90))}">` +
                    g.item.map(ra => `<option value="${ra.id}" ${ra.id === terpilih ? 'selected' : ''}>${escape(ra.uraian)}</option>`).join('') +
                    '</optgroup>').join('');
            }

            document.querySelectorAll('select.pilih-rencana-aksi').forEach(select => {
                isiPilihanRencanaAksi(select);
                if (select.dataset.tanggalDari) {
                    document.getElementById(select.dataset.tanggalDari)?.addEventListener('change', () => isiPilihanRencanaAksi(select));
                }
            });

            @if ($penugasan->is_mandiri && $penugasan->status === 'ditolak' && $izin['update'])
                function ubahAjukanUlang() {
                    const payload = {
                        nama_tugas: document.getElementById('ubahNamaTugas').value,
                        deskripsi: document.getElementById('ubahDeskripsi').value,
                        tanggal_selesai: document.getElementById('ubahTanggalSelesai').value,
                        jam_selesai: document.getElementById('ubahJamSelesai').value,
                    };
                    fetch(`{{ url('/penugasan') }}/${penugasanId}`, {
                            method: 'PUT',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        })
                        .then(r => r.json())
                        .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                }
            @endif

            // Halaman dinamis: polling ringan mendeteksi perubahan (status, progress, bukti baru,
            // revisi, pengajuan perpanjangan) dari pihak lain (mis. atasan menilai saat pegawai
            // masih membuka halaman ini) lalu memuat ulang otomatis — dilewati selagi ada modal
            // terbuka supaya tidak mengganggu input yang sedang diisi pengguna.
            (function() {
                const metaAwal = {
                    updatedAt: @json(optional($penugasan->updated_at)->toIso8601String()),
                    status: @json($penugasan->status),
                    progressPersen: @json((float) $penugasan->progress_persen),
                    attachedFilesCount: {{ $penugasan->buktiDukung->count() }},
                    progressCount: {{ $penugasan->progress->count() }},
                    historyRevisiCount: {{ $penugasan->historyRevisi->count() }},
                    perpanjanganWaktuCount: {{ $penugasan->perpanjanganWaktu->count() }},
                };
                const metaUrl = `{{ url('/penugasan') }}/${penugasanId}/meta`;
                const intervalMs = 12000;

                function adaModalTerbuka() {
                    return document.querySelector('.modal.show') !== null;
                }

                function cekPembaruan() {
                    if (document.hidden || adaModalTerbuka()) {
                        return;
                    }

                    fetch(metaUrl, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(r => r.ok ? r.json() : Promise.reject())
                        .then(data => {
                            const berubah = data.updated_at !== metaAwal.updatedAt ||
                                data.status !== metaAwal.status ||
                                Number(data.progress_persen) !== metaAwal.progressPersen ||
                                data.attached_files_count !== metaAwal.attachedFilesCount ||
                                data.progress_count !== metaAwal.progressCount ||
                                data.history_revisi_count !== metaAwal.historyRevisiCount ||
                                data.perpanjangan_waktu_count !== metaAwal.perpanjanganWaktuCount;

                            if (berubah) {
                                window.location.reload();
                            }
                        })
                        .catch(() => {
                            // Diamkan kegagalan sesaat (mis. koneksi terputus) — dicoba lagi di interval berikutnya.
                        });
                }

                setInterval(cekPembaruan, intervalMs);
            })();
        </script>
    @endpush
@endsection

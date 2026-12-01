@extends('layouts.main')

@php
    $namaBulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $namaBulanPanjang = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $milikSendiri = auth()->id() === $skp->pegawai_id;
    $jumlahEkspektasi = collect($ekspektasi)->filter()->count();
    $urlKembali = $milikSendiri ? route('kinerja.skp.index') : route('kinerja.skp-bawahan.index', ['tahun' => $skp->tahun]);
    $tabs = [
        'rhk' => ['label' => 'RHK & Indikator', 'ikon' => 'bi-list-check', 'jumlah' => $skp->rhk->count()],
        'rencana-aksi' => ['label' => 'Rencana Aksi', 'ikon' => 'bi-calendar3', 'jumlah' => null],
        'perilaku' => ['label' => 'Perilaku Kerja', 'ikon' => 'bi-person-heart', 'jumlah' => $jumlahEkspektasi.'/7'],
    ];
@endphp

@section('main')
    <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1 class="d-flex align-items-center gap-2 flex-wrap">
                SKP {{ $skp->tahun }}
                @if (! $milikSendiri)
                    <span class="fs-6 fw-normal text-body-secondary">— {{ $skp->pegawai->nama }}</span>
                @endif
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    @if ($milikSendiri)
                        <li class="breadcrumb-item"><a href="{{ route('kinerja.skp.index') }}">SKP Saya</a></li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ $urlKembali }}">SKP Bawahan</a></li>
                    @endif
                    <li class="breadcrumb-item active">SKP {{ $skp->tahun }}</li>
                </ol>
            </nav>
        </div>
        <a href="{{ $urlKembali }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($skp->is_aktif)
            <div class="alert alert-secondary d-flex gap-2 align-items-center">
                <i class="bi bi-archive"></i>
                <div>Ini SKP versi {{ $skp->versi }} yang sudah <strong>tidak aktif</strong> karena ada versi yang lebih baru. Isinya hanya dapat dilihat.</div>
            </div>
        @endunless

        {{-- Layar kecil: ringkasan status di atas; panel lengkap berada setelah isi SKP. --}}
        <div class="card shadow-sm border-0 d-xl-none mb-3">
            <div class="card-body py-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div>
                    @include('penugasan::kinerja.skp.partials.badge-status', ['skp' => $skp])
                    <div class="small text-body-secondary mt-1">Penilai: {{ $skp->pejabatPenilai->nama }}</div>
                </div>
                <a href="#{{ $bisaPeriksa && $skp->rhk->isNotEmpty() ? 'pemeriksaan' : 'panel-tahapan' }}" class="btn btn-sm {{ $bisaPeriksa && $skp->perluDiperiksa() ? 'btn-primary' : 'btn-outline-secondary' }}">
                    @if ($bisaPeriksa && $skp->rhk->isNotEmpty())
                        <i class="bi bi-clipboard-check me-1"></i>Ke pemeriksaan
                    @else
                        <i class="bi bi-signpost-split me-1"></i>Tahapan
                    @endif
                </a>
            </div>
        </div>

        <div class="row g-3">
            {{-- Kolom utama: isi SKP dalam tab --}}
            <div class="col-xl-8">
                <div class="card shadow-sm border-0 mb-0">
                    <div class="card-header bg-transparent border-bottom-0 pt-3 pb-0">
                        <ul class="nav nav-tabs card-header-tabs flex-nowrap overflow-x-auto overflow-y-hidden tab-skp" role="tablist">
                            @foreach ($tabs as $kunci => $item)
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link {{ $tab === $kunci ? 'active' : '' }}" type="button" role="tab"
                                        data-bs-toggle="tab" data-bs-target="#tab-{{ $kunci }}" data-tab="{{ $kunci }}"
                                        aria-controls="tab-{{ $kunci }}" aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}">
                                        <i class="bi {{ $item['ikon'] }} me-1"></i>{{ $item['label'] }}
                                        @if ($item['jumlah'] !== null)
                                            <span class="badge rounded-pill bg-body-secondary text-body ms-1">{{ $item['jumlah'] }}</span>
                                        @endif
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="card-body tab-content pt-3">
                        {{-- ===== Tab RHK ===== --}}
                        <div class="tab-pane fade {{ $tab === 'rhk' ? 'show active' : '' }}" id="tab-rhk" role="tabpanel">
                            @forelse ($skp->rhk as $rhk)
                                <div class="border rounded p-3 mb-3">
                                    <div class="d-flex justify-content-between gap-2">
                                        <div class="flex-grow-1">
                                            <div class="mb-2 d-flex gap-1 flex-wrap">
                                                <span class="badge bg-primary-subtle text-primary-emphasis">RHK {{ $rhk->urutan }}</span>
                                                <span class="badge {{ $rhk->jenis === 'utama' ? 'bg-info-subtle text-info-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                                                    {{ $rhk->jenis === 'utama' ? 'Utama' : 'Tambahan' }}
                                                </span>
                                            </div>
                                            <div class="fw-semibold" style="white-space: pre-wrap;">{{ $rhk->teks_rhk }}</div>
                                            @if ($rhk->rhk_atasan_diintervensi)
                                                <div class="small text-body-secondary mt-1" style="white-space: pre-wrap;"><i class="bi bi-diagram-2 me-1"></i>Mengintervensi RHK atasan: {{ $rhk->rhk_atasan_diintervensi }}</div>
                                            @endif
                                        </div>
                                        @if ($bisaUbah)
                                            <div class="d-flex align-items-start gap-1 flex-shrink-0">
                                                <div class="btn-group btn-group-sm" role="group" aria-label="Urutan RHK {{ $rhk->urutan }}">
                                                    @foreach (['naik' => 'bi-arrow-up', 'turun' => 'bi-arrow-down'] as $arah => $ikon)
                                                        @php $tepi = $arah === 'naik' ? $loop->parent->first : $loop->parent->last; @endphp
                                                        <form method="POST" action="{{ route('kinerja.rhk.pindah', [$rhk, $arah]) }}" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-secondary {{ $arah === 'naik' ? 'rounded-end-0' : 'rounded-start-0' }}"
                                                                title="Pindah {{ $arah }}" @disabled($tepi)><i class="bi {{ $ikon }}"></i></button>
                                                        </form>
                                                    @endforeach
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse"
                                                    data-bs-target="#ubah-rhk-{{ $rhk->id }}"><i class="bi bi-pencil me-1"></i>Ubah</button>
                                                <form method="POST" action="{{ route('kinerja.rhk.destroy', $rhk) }}" class="form-konfirmasi"
                                                    data-konfirmasi="Hapus RHK {{ $rhk->urutan }} beserta indikator dan rencana aksinya?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus RHK"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm small mt-3 mb-0">
                                            <thead class="table-light">
                                                <tr><th style="width: 15%">Aspek</th><th>Indikator</th><th style="width: 25%">Target</th></tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($rhk->indikator as $indikator)
                                                    <tr>
                                                        <td class="text-capitalize">{{ $indikator->aspek }}</td>
                                                        <td>{{ $indikator->teks_indikator }}</td>
                                                        <td>{{ $indikator->target }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($bisaUbah)
                                        <div class="collapse {{ old('_form') === 'rhk-'.$rhk->id ? 'show' : '' }}" id="ubah-rhk-{{ $rhk->id }}">
                                            <div class="border-top mt-3 pt-3">
                                                @include('penugasan::kinerja.skp.partials.form-rhk', [
                                                    'action' => route('kinerja.rhk.update', $rhk),
                                                    'method' => 'PUT',
                                                    'formId' => 'rhk-'.$rhk->id,
                                                    'rhk' => $rhk,
                                                ])
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center text-body-secondary py-4">
                                    <i class="bi bi-list-check fs-2 d-block mb-2"></i>
                                    <p class="mb-0">Belum ada RHK.</p>
                                    @if ($bisaUbah)
                                        <p class="small mb-0">Buka SKP Anda di e-Kinerja BKN, lalu salin RHK satu per satu menggunakan form di bawah.</p>
                                    @endif
                                </div>
                            @endforelse

                            @if ($bisaUbah)
                                <div class="border rounded p-3 border-primary-subtle bg-primary-subtle bg-opacity-25">
                                    <button class="btn btn-sm btn-primary {{ $skp->rhk->isEmpty() ? 'd-none' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#tambah-rhk">
                                        <i class="bi bi-plus-circle me-1"></i>Tambah RHK
                                    </button>
                                    <div class="collapse {{ old('_form') === 'rhk-baru' || $skp->rhk->isEmpty() ? 'show' : '' }}" id="tambah-rhk">
                                        <h6 class="fw-semibold {{ $skp->rhk->isEmpty() ? '' : 'mt-3' }}">RHK {{ $skp->rhk->count() + 1 }}</h6>
                                        @include('penugasan::kinerja.skp.partials.form-rhk', [
                                            'action' => route('kinerja.rhk.store', $skp),
                                            'method' => 'POST',
                                            'formId' => 'rhk-baru',
                                            'rhk' => null,
                                        ])
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- ===== Tab Rencana Aksi ===== --}}
                        <div class="tab-pane fade {{ $tab === 'rencana-aksi' ? 'show active' : '' }}" id="tab-rencana-aksi" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <h6 class="fw-semibold mb-0">{{ $namaBulanPanjang[$bulan] }} {{ $skp->tahun }}</h6>
                                    <div class="small text-body-secondary">Rencana aksi diisi paling lambat tanggal {{ config('penugasan.kinerja.batas_isi_rencana_aksi') }} setiap bulan.</div>
                                </div>
                                @if ($bisaKelolaRencanaAksi && $bulan > 1 && $skp->rhk->isNotEmpty())
                                    <form method="POST" action="{{ route('kinerja.rencana-aksi.salin', $skp) }}">
                                        @csrf
                                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-clipboard-plus me-1"></i>Salin dari {{ $namaBulanPanjang[$bulan - 1] }}
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="bulan-grid my-3" role="navigation" aria-label="Pilih bulan">
                                @foreach ($namaBulan as $nomor => $nama)
                                    @php
                                        $jumlah = (int) ($jumlahRencanaAksiPerBulan[$nomor] ?? 0);
                                        $terkunci = in_array($nomor, $bulanTerkunci, true);
                                    @endphp
                                    <a href="{{ route('kinerja.skp.show', [$skp, 'tab' => 'rencana-aksi', 'bulan' => $nomor]) }}"
                                        class="btn btn-sm {{ $nomor === $bulan ? 'btn-primary' : 'btn-outline-secondary' }} d-flex flex-column py-1"
                                        @if ($nomor === $bulan) aria-current="page" @endif>
                                        <span>{{ $nama }}</span>
                                        <span class="small {{ $nomor === $bulan ? '' : ($jumlah ? 'text-success-emphasis' : 'text-body-secondary') }}">
                                            @if ($terkunci)<i class="bi bi-lock-fill me-1" title="Terkunci"></i>@endif{{ $jumlah ?: '–' }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>

                            @if ($milikSendiri && $skp->is_aktif && in_array($bulan, $bulanTerkunci, true))
                                <div class="alert alert-secondary small d-flex gap-2">
                                    <i class="bi bi-lock"></i>
                                    <div>Rencana aksi {{ $namaBulanPanjang[$bulan] }} sudah melewati batas pengisian (tanggal {{ config('penugasan.kinerja.batas_isi_rencana_aksi') }} bulan berjalan) dan hanya dapat dilihat.</div>
                                </div>
                            @endif

                            @forelse ($skp->rhk as $rhk)
                                <div class="border rounded mb-3">
                                    <div class="px-3 py-2 bg-body-tertiary border-bottom small d-flex gap-2">
                                        <span class="badge bg-primary-subtle text-primary-emphasis align-self-start">RHK {{ $rhk->urutan }}</span>
                                        <span class="text-body-secondary">{{ \Illuminate\Support\Str::limit($rhk->teks_rhk, 140) }}</span>
                                    </div>
                                    <ul class="list-group list-group-flush">
                                        @forelse ($rhk->rencanaAksi as $rencanaAksi)
                                            <li class="list-group-item d-flex justify-content-between gap-2">
                                                <div>
                                                    <div style="white-space: pre-wrap;">{{ $rencanaAksi->uraian }}</div>
                                                    @if ($rencanaAksi->target_kuantitas !== null)
                                                        <span class="badge bg-body-secondary text-body fw-normal mt-1">
                                                            <i class="bi bi-bullseye me-1"></i>{{ rtrim(rtrim($rencanaAksi->target_kuantitas, '0'), '.') }} {{ $rencanaAksi->satuan }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if ($bisaKelolaRencanaAksi)
                                                    <form method="POST" action="{{ route('kinerja.rencana-aksi.destroy', $rencanaAksi) }}" class="form-konfirmasi"
                                                        data-konfirmasi="Hapus rencana aksi ini?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus rencana aksi"><i class="bi bi-trash"></i></button>
                                                    </form>
                                                @endif
                                            </li>
                                        @empty
                                            <li class="list-group-item small text-body-secondary fst-italic">Belum ada rencana aksi bulan ini.</li>
                                        @endforelse
                                    </ul>

                                    @if ($bisaKelolaRencanaAksi)
                                        <form method="POST" action="{{ route('kinerja.rencana-aksi.store', $rhk) }}" class="row g-2 p-2 border-top m-0">
                                            @csrf
                                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                                            <div class="col-md-7">
                                                <input type="text" class="form-control form-control-sm" name="uraian" placeholder="Uraian rencana aksi" required aria-label="Uraian rencana aksi">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="target_kuantitas" placeholder="Target" aria-label="Target kuantitas">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <input type="text" class="form-control form-control-sm" name="satuan" placeholder="Satuan" aria-label="Satuan">
                                            </div>
                                            <div class="col-md-1 d-grid">
                                                <button type="submit" class="btn btn-sm btn-primary" title="Tambah rencana aksi"><i class="bi bi-plus-lg"></i></button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center text-body-secondary py-4">
                                    <i class="bi bi-calendar3 fs-2 d-block mb-2"></i>
                                    Tambahkan RHK terlebih dahulu.
                                </div>
                            @endforelse
                        </div>

                        {{-- ===== Tab Perilaku ===== --}}
                        <div class="tab-pane fade {{ $tab === 'perilaku' ? 'show active' : '' }}" id="tab-perilaku" role="tabpanel">
                            <p class="small text-body-secondary">
                                Ekspektasi khusus pimpinan per aspek BerAKHLAK, bila tercantum di SKP e-Kinerja.
                                Aspek yang tidak memiliki ekspektasi khusus boleh dikosongkan.
                            </p>

                            @if ($bisaUbah)
                                <form method="POST" action="{{ route('kinerja.skp.ekspektasi-perilaku', $skp) }}">
                                    @csrf
                                    @method('PUT')
                                    @foreach ($aspekBerakhlak as $aspek)
                                        <div class="row g-2 mb-2 align-items-start">
                                            <label class="col-md-3 col-form-label col-form-label-sm fw-semibold" for="ekspektasi-{{ $aspek->value }}">{{ $aspek->label() }}</label>
                                            <div class="col-md-9">
                                                <textarea class="form-control form-control-sm" rows="2" id="ekspektasi-{{ $aspek->value }}"
                                                    name="ekspektasi[{{ $aspek->value }}]" placeholder="Tidak ada ekspektasi khusus">{{ old('ekspektasi.'.$aspek->value, $ekspektasi[$aspek->value] ?? '') }}</textarea>
                                            </div>
                                        </div>
                                    @endforeach
                                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i>Simpan ekspektasi</button>
                                </form>
                            @elseif ($jumlahEkspektasi === 0)
                                <div class="text-center text-body-secondary py-4">
                                    <i class="bi bi-person-heart fs-2 d-block mb-2"></i>
                                    Tidak ada ekspektasi khusus pimpinan.
                                </div>
                            @else
                                <dl class="row mb-0 small">
                                    @foreach ($aspekBerakhlak as $aspek)
                                        @if (filled($ekspektasi[$aspek->value] ?? null))
                                            <dt class="col-md-3">{{ $aspek->label() }}</dt>
                                            <dd class="col-md-9">{{ $ekspektasi[$aspek->value] }}</dd>
                                        @endif
                                    @endforeach
                                </dl>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom samping: ringkasan, tahapan, pemeriksaan --}}
            <div class="col-xl-4">
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body pt-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            @include('penugasan::kinerja.skp.partials.badge-status', ['skp' => $skp])
                            @if ($bisaUbah)
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-gear"></i><span class="visually-hidden">Pengaturan SKP</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <button class="dropdown-item" type="button" data-bs-toggle="collapse" data-bs-target="#form-periode">
                                                <i class="bi bi-calendar-range me-2"></i>Ubah periode
                                            </button>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('kinerja.skp.versi-baru', $skp) }}" class="form-konfirmasi"
                                                data-konfirmasi="Buat SKP versi baru? Gunakan hanya bila SKP di e-Kinerja berubah karena mutasi atau perubahan jabatan. SKP ini dinonaktifkan dan RHK-nya disalin ke versi baru.">
                                                @csrf
                                                <button type="submit" class="dropdown-item"><i class="bi bi-files me-2"></i>Buat versi baru (mutasi)</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            @endif
                        </div>

                        <dl class="row small mb-0">
                            @unless ($milikSendiri)
                                <dt class="col-5 fw-normal text-body-secondary">Pegawai</dt>
                                <dd class="col-7">{{ $skp->pegawai->nama }}</dd>
                            @endunless
                            <dt class="col-5 fw-normal text-body-secondary">Pejabat penilai</dt>
                            <dd class="col-7">{{ $skp->pejabatPenilai->nama }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary">Periode</dt>
                            <dd class="col-7">{{ $skp->periode_mulai->locale('id')->translatedFormat('j M Y') }} – {{ $skp->periode_selesai->locale('id')->translatedFormat('j M Y') }}</dd>
                            @if ($skp->versi > 1)
                                <dt class="col-5 fw-normal text-body-secondary">Versi</dt>
                                <dd class="col-7">{{ $skp->versi }}</dd>
                            @endif
                            @if ($skp->diperiksa_at)
                                <dt class="col-5 fw-normal text-body-secondary">Diperiksa</dt>
                                <dd class="col-7">{{ $skp->diperiksa_at->locale('id')->translatedFormat('j M Y, H.i') }}</dd>
                            @endif
                        </dl>

                        <div class="row g-2 text-center mt-2">
                            <div class="col-4">
                                <div class="border rounded py-2">
                                    <div class="fs-5 fw-semibold">{{ $skp->rhk->count() }}</div>
                                    <div class="small text-body-secondary">RHK</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded py-2">
                                    <div class="fs-5 fw-semibold">{{ $jumlahIndikator }}</div>
                                    <div class="small text-body-secondary">Indikator</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded py-2">
                                    <div class="fs-5 fw-semibold">{{ (int) ($jumlahRencanaAksiPerBulan[$bulan] ?? 0) }}</div>
                                    <div class="small text-body-secondary">Aksi {{ $namaBulan[$bulan] }}</div>
                                </div>
                            </div>
                        </div>

                        @if ($bisaUbah)
                            <div class="collapse mt-3" id="form-periode">
                                <form method="POST" action="{{ route('kinerja.skp.update', $skp) }}" class="border rounded p-2">
                                    @csrf
                                    @method('PUT')
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small mb-1" for="periode_mulai">Awal periode</label>
                                            <input type="date" class="form-control form-control-sm" id="periode_mulai" name="periode_mulai"
                                                value="{{ old('periode_mulai', $skp->periode_mulai->toDateString()) }}" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1" for="periode_selesai">Akhir periode</label>
                                            <input type="date" class="form-control form-control-sm" id="periode_selesai" name="periode_selesai"
                                                value="{{ old('periode_selesai', $skp->periode_selesai->toDateString()) }}" required>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary mt-2">Simpan periode</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card shadow-sm border-0 mb-3" id="panel-tahapan">
                    <div class="card-body pt-3">
                        <h6 class="fw-semibold mb-3">Tahapan SKP</h6>
                        @include('penugasan::kinerja.skp.partials.tahapan', compact('skp', 'milikSendiri', 'bisaPeriksa'))
                    </div>
                </div>

                @if ($bisaPeriksa)
                    <div class="card shadow-sm border-0 border-start border-4 border-primary mb-3" id="pemeriksaan">
                        <div class="card-body pt-3">
                            <h6 class="fw-semibold mb-1"><i class="bi bi-clipboard-check me-1"></i>Pemeriksaan SKP</h6>
                            <p class="small text-body-secondary">Bandingkan tab <strong>RHK & Indikator</strong> dengan SKP pegawai di e-Kinerja BKN.</p>

                            @if ($skp->rhk->isEmpty())
                                <div class="small text-body-secondary fst-italic">Belum ada RHK yang dapat diperiksa.</div>
                            @else
                                <form method="POST" action="{{ route('kinerja.skp.periksa', $skp) }}" id="form-periksa">
                                    @csrf
                                    <input type="hidden" name="hasil" value="{{ old('hasil') }}">
                                    <div class="collapse {{ old('hasil') === 'draf' ? 'show' : '' }}" id="catatan-pemeriksaan">
                                        <label class="form-label small" for="catatan">Apa yang perlu diperbaiki?</label>
                                        <textarea class="form-control form-control-sm mb-2" id="catatan" name="catatan" rows="3"
                                            placeholder="Mis. target indikator RHK 2 berbeda dengan e-Kinerja.">{{ old('catatan') }}</textarea>
                                        <button type="submit" class="btn btn-sm btn-warning w-100" data-hasil="draf">
                                            <i class="bi bi-arrow-return-left me-1"></i>Kirim catatan & kembalikan
                                        </button>
                                    </div>
                                    <div class="d-grid gap-2 {{ old('hasil') === 'draf' ? 'd-none' : '' }}" id="pilihan-pemeriksaan">
                                        <button type="submit" class="btn btn-success" data-hasil="sesuai">
                                            <i class="bi bi-check-circle me-1"></i>Tandai sesuai e-Kinerja
                                        </button>
                                        <button type="button" class="btn btn-outline-warning" id="tombol-kembalikan">
                                            <i class="bi bi-arrow-return-left me-1"></i>Kembalikan dengan catatan
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        .bulan-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .375rem; }
        @media (min-width: 768px) { .bulan-grid { grid-template-columns: repeat(12, minmax(0, 1fr)); } }
        .bulan-grid .btn { line-height: 1.2; }
        .tahapan-skp__tanda { width: 1.75rem; height: 1.75rem; font-size: .8rem; font-weight: 600; }
        .tab-skp { scrollbar-width: none; }
        .tab-skp .nav-link { white-space: nowrap; }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Simpan tab aktif di URL agar kembali ke tab yang sama setelah form dikirim.
            document.querySelectorAll('[data-bs-toggle="tab"][data-tab]').forEach(function (tombol) {
                tombol.addEventListener('shown.bs.tab', function () {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tombol.dataset.tab);
                    window.history.replaceState(null, '', url);
                });
            });

            document.querySelectorAll('.form-konfirmasi').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        text: form.dataset.konfirmasi,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, lanjutkan',
                        cancelButtonText: 'Batal',
                    }).then(function (hasil) {
                        if (hasil.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });

            const formPeriksa = document.getElementById('form-periksa');
            if (formPeriksa) {
                formPeriksa.querySelectorAll('[data-hasil]').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        formPeriksa.querySelector('input[name="hasil"]').value = tombol.dataset.hasil;
                    });
                });
                document.getElementById('tombol-kembalikan').addEventListener('click', function () {
                    document.getElementById('pilihan-pemeriksaan').classList.add('d-none');
                    bootstrap.Collapse.getOrCreateInstance(document.getElementById('catatan-pemeriksaan')).show();
                    document.getElementById('catatan').focus();
                });
            }

            document.querySelectorAll('.form-rhk').forEach(function (form) {
                const daftar = form.querySelector('.indikator-list');

                function nomoriUlang() {
                    daftar.querySelectorAll('.indikator-row').forEach(function (baris, indeks) {
                        baris.querySelectorAll('[name]').forEach(function (input) {
                            input.name = input.name.replace(/indikator\[\d+\]/, 'indikator[' + indeks + ']');
                        });
                    });
                }

                form.querySelector('.btn-tambah-indikator').addEventListener('click', function () {
                    const baru = daftar.querySelector('.indikator-row').cloneNode(true);
                    baru.querySelectorAll('input').forEach(function (input) { input.value = ''; });
                    daftar.appendChild(baru);
                    nomoriUlang();
                    baru.querySelector('input').focus();
                });

                daftar.addEventListener('click', function (event) {
                    const tombol = event.target.closest('.btn-hapus-indikator');
                    if (tombol && daftar.querySelectorAll('.indikator-row').length > 1) {
                        tombol.closest('.indikator-row').remove();
                        nomoriUlang();
                    }
                });
            });
        });
    </script>
@endpush

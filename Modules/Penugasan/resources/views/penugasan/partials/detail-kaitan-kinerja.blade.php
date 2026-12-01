{{-- FR-2.11: RHK dan rencana aksi terkait, tombol folder bukti dukung, serta pemilihan ulang kaitan (FR-2.6, plan E2 §3.4). --}}
@php
    $rencanaAksi = $penugasan->rencanaAksi;
    $rhk = $rencanaAksi?->rhk;
@endphp
<div class="card shadow-sm border-0 mb-3" id="kaitanKinerja">
    <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Kaitan Kinerja</h6>
        @if ($urlFolderBuktiDukung)
            <a href="{{ $urlFolderBuktiDukung }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-folder2-open me-1"></i>Buka folder bukti dukung
            </a>
        @endif
    </div>
    <div class="card-body pt-3">
        @if ($rencanaAksi)
            <div class="mb-2">
                <small class="text-muted d-block">{{ $rhk?->jenis === 'tambahan' ? 'RHK Tambahan' : 'RHK '.$rhk?->urutan }}</small>
                <div class="fw-semibold">{{ $rhk?->teks_rhk }}</div>
            </div>
            <div class="mb-2">
                <small class="text-muted d-block">Rencana aksi {{ \Illuminate\Support\Carbon::create($rencanaAksi->tahun, $rencanaAksi->bulan)->locale('id')->translatedFormat('F Y') }}</small>
                <div>{{ $rencanaAksi->uraian }}
                    @if ($rencanaAksi->target_kuantitas)
                        <span class="text-muted">· target {{ (float) $rencanaAksi->target_kuantitas }} {{ $rencanaAksi->satuan }}</span>
                    @endif
                </div>
            </div>
            @if ($penugasan->rencanaAksiTidakSesuaiBulanDeadline())
                <div class="alert alert-warning py-2 small mb-2">
                    <i class="bi bi-exclamation-triangle me-1"></i>Rencana aksi tidak sesuai bulan deadline ({{ $penugasan->deadlineLabel() }}). Pilih ulang rencana aksi di bulan deadline.
                </div>
            @endif
        @else
            <p class="mb-2 {{ $penugasan->kategoriKinerja() === 'belum_terkait' ? 'text-warning-emphasis' : 'text-muted' }}">
                @switch($penugasan->kategoriKinerja())
                    @case('non_asn')
                        Pegawai bukan ASN, tugas ini tidak memerlukan RHK.
                    @break
                    @case('lain_lain')
                        Tugas tambahan tanpa RHK tambahan — masuk kategori <strong>Tugas Lain-lain</strong>.
                    @break
                    @default
                        <i class="bi bi-exclamation-circle me-1"></i>Tugas pokok ini belum dikaitkan ke rencana aksi. Penerima wajib memilihnya sebelum menerima tugas.
                @endswitch
            </p>
        @endif

        @if ($penugasan->grup_id && auth()->id() === $penugasan->pemberi_tugas_id && $penugasan->grupAnggota->isNotEmpty())
            <div class="border-top pt-2 mt-2">
                <small class="text-muted d-block mb-1">Kaitan anggota grup lain</small>
                <ul class="list-unstyled small mb-0">
                    @foreach ($penugasan->grupAnggota as $anggota)
                        <li><strong>{{ $anggota->pegawai?->nama }}</strong>:
                            {{ $anggota->rencanaAksi?->uraian ?? 'belum dikaitkan' }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($izin['kaitkanRencanaAksi'] && ! $izin['terima'])
            <div class="border-top pt-3 mt-2">
                <label class="form-label small fw-semibold" for="kaitanRencanaAksi">{{ $rencanaAksi ? 'Ubah rencana aksi' : 'Kaitkan ke rencana aksi Anda' }}</label>
                <div class="input-group input-group-sm">
                    <select class="form-select pilih-rencana-aksi" id="kaitanRencanaAksi" data-terpilih="{{ $penugasan->rencana_aksi_id }}"></select>
                    <button type="button" class="btn btn-outline-primary" onclick="simpanKaitanRencanaAksi()">Simpan</button>
                </div>
            </div>
            @push('scripts')
                <script>
                    function simpanKaitanRencanaAksi() {
                        postJson(@json(route('penugasan.kaitkan-rencana-aksi', $penugasan->id)), {
                                rencana_aksi_id: document.getElementById('kaitanRencanaAksi').value || null
                            })
                            .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                    }
                </script>
            @endpush
        @endif
    </div>
</div>

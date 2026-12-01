{{-- PRD E4: ringkasan aspek waktu, kuantitas, kualitas + form verifikasi pemberi tugas. --}}
@php
    $tampilkanPanel = in_array($penugasan->status, ['selesai', 'tidak_diterima'], true) || $penugasan->verifikasi->isNotEmpty();
    $penilaianModelLama = $penugasan->realisasi_persen !== null && $penugasan->verifikasi->isEmpty();
    $verifikasiTerakhir = $penugasan->verifikasi->first();
    $kuantitasTercapai = $penugasan->kuantitas_tercapai;
    $kuantitasPerkiraan = $penugasan->target_value === null
        || ($penugasan->capaian_kuantitas !== null && (float) $penugasan->capaian_kuantitas >= (float) $penugasan->target_value);
@endphp

@if ($tampilkanPanel)
    <div class="card shadow-sm border-0 mb-3" id="panelVerifikasi">
        <div class="card-header bg-white d-flex align-items-center justify-content-between">
            <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-clipboard-check me-2 text-primary"></i>Verifikasi</h6>
            @if ($penugasan->sudahDiterima())
                <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-lock me-1"></i>Diterima, terkunci</span>
            @elseif ($penugasan->status === 'tidak_diterima')
                <span class="badge bg-dark-subtle text-dark-emphasis"><i class="bi bi-lock me-1"></i>Tidak diterima</span>
            @elseif ($penugasan->status === 'selesai')
                <span class="badge bg-info-subtle text-info-emphasis">Menunggu verifikasi</span>
            @endif
        </div>
        <div class="card-body pt-3">
            @if ($penilaianModelLama)
                <div class="alert alert-secondary small mb-0">
                    <div class="fw-semibold mb-1"><i class="bi bi-archive me-1"></i>Penilaian model lama</div>
                    Realisasi {{ (float) $penugasan->realisasi_persen }}% · Nilai akhir {{ $penugasan->nilai_akhir }}
                    @if ($penugasan->catatan_validasi)
                        <div class="mt-1">{{ $penugasan->catatan_validasi }}</div>
                    @endif
                </div>
            @else
                {{-- Tiga aspek: waktu (otomatis), kuantitas (otomatis), kualitas (dipilih atasan) --}}
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <div class="border rounded-3 p-2 h-100">
                            <small class="text-muted d-block"><i class="bi bi-stopwatch me-1"></i>Waktu</small>
                            @if ($penugasan->ketepatan_waktu)
                                <span class="fw-semibold {{ $penugasan->ketepatan_waktu->value === 'terlambat' ? 'text-danger-emphasis' : 'text-success-emphasis' }}">{{ $penugasan->ketepatan_waktu->label() }}</span>
                                @if ($penugasan->lamaTerlambatLabel())
                                    <small class="d-block text-muted">Lewat {{ $penugasan->lamaTerlambatLabel() }}</small>
                                @endif
                            @else
                                <span class="text-muted small">Belum diajukan</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-3 p-2 h-100">
                            <small class="text-muted d-block"><i class="bi bi-bullseye me-1"></i>Kuantitas</small>
                            @php $tercapai = $kuantitasTercapai ?? $kuantitasPerkiraan; @endphp
                            <span class="fw-semibold {{ $tercapai ? 'text-success-emphasis' : 'text-danger-emphasis' }}">{{ $tercapai ? 'Tercapai' : 'Tidak Tercapai' }}</span>
                            <small class="d-block text-muted">
                                @if ($penugasan->target_value !== null)
                                    {{ $penugasan->capaian_kuantitas !== null ? (float) $penugasan->capaian_kuantitas : '-' }} / {{ (float) $penugasan->target_value }} {{ $penugasan->satuan }}
                                @else
                                    Tanpa target
                                @endif
                                {{ $kuantitasTercapai === null ? '(perkiraan)' : '' }}
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-3 p-2 h-100">
                            <small class="text-muted d-block"><i class="bi bi-gem me-1"></i>Kualitas</small>
                            @if ($penugasan->kualitas)
                                <span class="fw-semibold">{{ $penugasan->kualitas->label() }}</span>
                            @else
                                <span class="text-muted small">Dipilih saat verifikasi</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($verifikasiTerakhir && $verifikasiTerakhir->catatan && ! $izin['verifikasi'])
                    <div class="alert {{ $verifikasiTerakhir->hasil->value === 'diterima' ? 'alert-success' : ($verifikasiTerakhir->hasil->value === 'ditolak' ? 'alert-dark' : 'alert-warning') }} small mb-3">
                        <div class="text-muted mb-1">Catatan {{ $verifikasiTerakhir->verifikator->nama ?? 'pemberi tugas' }} ({{ $verifikasiTerakhir->hasil->label() }}, {{ $verifikasiTerakhir->created_at->format('d M Y H.i') }})</div>
                        {{ $verifikasiTerakhir->catatan }}
                    </div>
                @endif

                @if ($izin['verifikasi'])
                    <form id="formVerifikasi" class="border-top pt-3" novalidate>
                        <label class="form-label fw-semibold d-block">Hasil verifikasi</label>
                        <div class="btn-group w-100 mb-3" role="group" aria-label="Hasil verifikasi">
                            <input type="radio" class="btn-check" name="hasil" id="hasilDiterima" value="diterima" checked>
                            <label class="btn btn-outline-success" for="hasilDiterima"><i class="bi bi-check2-circle me-1"></i>Diterima</label>
                            <input type="radio" class="btn-check" name="hasil" id="hasilRevisi" value="revisi">
                            <label class="btn btn-outline-warning" for="hasilRevisi"><i class="bi bi-arrow-repeat me-1"></i>Revisi</label>
                            <input type="radio" class="btn-check" name="hasil" id="hasilDitolak" value="ditolak">
                            <label class="btn btn-outline-dark" for="hasilDitolak"><i class="bi bi-x-circle me-1"></i>Ditolak</label>
                        </div>

                        <div id="bagianKualitas" class="mb-3">
                            <label class="form-label">Kualitas hasil kerja</label>
                            <div class="d-flex flex-wrap gap-3">
                                @foreach (\Modules\Penugasan\Enums\RatingEkspektasi::cases() as $rating)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="kualitas" id="kualitas-{{ $rating->value }}" value="{{ $rating->value }}" @checked($rating === \Modules\Penugasan\Enums\RatingEkspektasi::Sesuai)>
                                        <label class="form-check-label" for="kualitas-{{ $rating->value }}">{{ $rating->label() }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div id="bagianDeadlineRevisi" class="row g-2 mb-3 d-none">
                            <div class="col-7">
                                <label class="form-label" for="deadlineRevisi">Deadline revisi <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="deadlineRevisi" min="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-5">
                                <label class="form-label" for="jamRevisi">Jam <span class="text-muted small">(opsional)</span></label>
                                <input type="time" class="form-control" id="jamRevisi">
                            </div>
                            <div class="form-text">Tanpa jam berarti 23.59 WIT. Status ketepatan waktu sebelumnya tidak direset.</div>
                        </div>

                        <div id="bagianCatatan" class="mb-3 d-none">
                            <label class="form-label" for="catatanVerifikasi">Catatan <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="catatanVerifikasi" rows="3" maxlength="2000"></textarea>
                            <div class="form-text" id="petunjukCatatan"></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <small class="text-muted" id="ringkasanAksiVerifikasi">Tugas akan diterima dan terkunci.</small>
                            <button type="submit" class="btn btn-primary" id="tombolVerifikasi"><i class="bi bi-send-check me-1"></i>Simpan Verifikasi</button>
                        </div>
                    </form>

                    @push('scripts')
                        <script>
                            (function() {
                                const form = document.getElementById('formVerifikasi');
                                const PETUNJUK = {
                                    revisi: ['Jelaskan apa yang perlu diperbaiki.', 'Tugas akan dikembalikan ke pegawai dengan deadline revisi.'],
                                    ditolak: ['Jelaskan alasan tugas tidak diterima.', 'Tugas berstatus Tidak Diterima (final): kualitas Di Bawah Ekspektasi, kuantitas Tidak Tercapai.'],
                                    kualitas: ['Catatan wajib bila kualitas bukan Sesuai Ekspektasi.', 'Tugas akan diterima dan terkunci.'],
                                };

                                const nilai = name => form.querySelector(`input[name="${name}"]:checked`)?.value;

                                function perbaruiTampilan() {
                                    const hasil = nilai('hasil');
                                    const kualitas = nilai('kualitas');
                                    const butuhCatatan = hasil !== 'diterima' || kualitas !== 'sesuai_ekspektasi';
                                    const kunci = hasil === 'diterima' ? 'kualitas' : hasil;

                                    document.getElementById('bagianKualitas').classList.toggle('d-none', hasil !== 'diterima');
                                    document.getElementById('bagianDeadlineRevisi').classList.toggle('d-none', hasil !== 'revisi');
                                    document.getElementById('bagianCatatan').classList.toggle('d-none', !butuhCatatan);
                                    document.getElementById('petunjukCatatan').textContent = PETUNJUK[kunci][0];
                                    document.getElementById('ringkasanAksiVerifikasi').textContent = PETUNJUK[kunci][1];
                                }

                                form.querySelectorAll('input[type="radio"]').forEach(el => el.addEventListener('change', perbaruiTampilan));
                                perbaruiTampilan();

                                form.addEventListener('submit', function(e) {
                                    e.preventDefault();
                                    const hasil = nilai('hasil');
                                    const payload = { hasil };
                                    const catatan = document.getElementById('catatanVerifikasi').value.trim();

                                    if (hasil === 'diterima') {
                                        payload.kualitas = nilai('kualitas');
                                    }
                                    if (!document.getElementById('bagianCatatan').classList.contains('d-none')) {
                                        if (!catatan) {
                                            showError(document.getElementById('petunjukCatatan').textContent);
                                            return;
                                        }
                                        payload.catatan = catatan;
                                    }
                                    if (hasil === 'revisi') {
                                        payload.deadline_revisi = document.getElementById('deadlineRevisi').value;
                                        payload.jam_revisi = document.getElementById('jamRevisi').value;
                                        if (!payload.deadline_revisi) {
                                            showError('Isi deadline revisi.');
                                            return;
                                        }
                                    }

                                    const kirim = () => postJson(@json(route('penugasan.verifikasi', $penugasan->id)), payload)
                                        .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));

                                    if (hasil === 'ditolak') {
                                        Swal.fire({
                                            title: 'Tandai tidak diterima?',
                                            text: 'Keputusan ini final dan tidak dapat diubah.',
                                            icon: 'warning',
                                            showCancelButton: true,
                                            confirmButtonText: 'Ya, tidak diterima',
                                            cancelButtonText: 'Batal'
                                        }).then(r => r.isConfirmed && kirim());
                                        return;
                                    }

                                    kirim();
                                });
                            })();
                        </script>
                    @endpush
                @elseif ($penugasan->status === 'selesai' && ! $penugasan->sudahDiterima())
                    <p class="text-muted small mb-0"><i class="bi bi-hourglass-split me-1"></i>Menunggu verifikasi pemberi tugas.</p>
                @endif
            @endif
        </div>
    </div>
@endif

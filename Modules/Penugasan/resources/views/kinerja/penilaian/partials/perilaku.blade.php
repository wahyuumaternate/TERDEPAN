{{--
    PRD E5: umpan balik perilaku bulanan per aspek BerAKHLAK + rating perilaku.
    Variabel: $data (UmpanBalikPerilakuService::susun), $bisaKelola, $bisaDiisi, $urlSimpan.
    Dipasang di halaman penilaian bawahan (E6); sementara dipakai halaman perilaku tersendiri.
--}}
@php
    $warnaRating = [
        'di_bawah_ekspektasi' => 'danger',
        'sesuai_ekspektasi' => 'primary',
        'di_atas_ekspektasi' => 'success',
    ];
    $bisaMengisi = $bisaKelola && $bisaDiisi;
@endphp

<div class="card shadow-sm border-0" id="panelPerilaku">
    <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-people me-2 text-primary"></i>Umpan Balik Perilaku · {{ $data['periode_label'] }}</h6>
        @if ($data['rating_perilaku'])
            <span class="badge bg-{{ $warnaRating[$data['rating_perilaku']] }}-subtle text-{{ $warnaRating[$data['rating_perilaku']] }}-emphasis" id="badgeRatingPerilaku">{{ $data['rating_perilaku_label'] }}</span>
        @else
            <span class="badge bg-body-secondary text-body" id="badgeRatingPerilaku">Rating belum dipilih</span>
        @endif
    </div>

    <div class="card-body pt-3">
        @if ($bisaMengisi)
            <form id="formPerilaku" novalidate>
                <p class="small text-body-secondary mb-3">
                    Tulis umpan balik untuk aspek yang perlu disampaikan. Ekspektasi khusus dari SKP pegawai ditampilkan sebagai acuan.
                    Isian tersimpan otomatis.
                </p>

                <div class="vstack gap-3 mb-4">
                    @foreach ($data['aspek'] as $baris)
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-1" for="aspek-{{ $baris['aspek'] }}">{{ $baris['label'] }}</label>
                                @if ($baris['ekspektasi'])
                                    <div class="small text-body-secondary border-start border-2 ps-2">
                                        <span class="d-block text-uppercase" style="font-size: .7rem; letter-spacing: .03em;">Ekspektasi SKP</span>
                                        {{ $baris['ekspektasi'] }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-9">
                                <textarea class="form-control form-control-sm" rows="2" maxlength="2000"
                                    id="aspek-{{ $baris['aspek'] }}" name="aspek[{{ $baris['aspek'] }}]"
                                    placeholder="Belum ada umpan balik">{{ $baris['umpan_balik'] }}</textarea>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="border-top pt-3">
                    <label class="form-label fw-semibold d-block mb-1">Rating perilaku</label>
                    <p class="small text-body-secondary mb-2">Pilih berdasarkan pengamatan Anda selama bulan ini. Sistem tidak memberi rekomendasi untuk perilaku.</p>
                    <div class="btn-group flex-wrap" role="group" aria-label="Rating perilaku">
                        @foreach (\Modules\Penugasan\Enums\RatingEkspektasi::cases() as $rating)
                            <input type="radio" class="btn-check" name="rating_perilaku" id="rating-{{ $rating->value }}" value="{{ $rating->value }}" @checked($data['rating_perilaku'] === $rating->value)>
                            <label class="btn btn-outline-{{ $warnaRating[$rating->value] }}" for="rating-{{ $rating->value }}">{{ $rating->label() }}</label>
                        @endforeach
                    </div>
                    <div class="form-text" id="petunjukRating">Bila rating bukan Sesuai Ekspektasi, isi umpan balik minimal satu aspek.</div>
                    <div class="invalid-feedback d-block d-none" id="galatPerilaku"></div>
                </div>

                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mt-3">
                    <small class="text-body-secondary" id="statusSimpanPerilaku" aria-live="polite">
                        @if ($data['tersimpan'])
                            <i class="bi bi-check2 me-1"></i>Tersimpan {{ \Carbon\Carbon::parse($data['diperbarui_at'])->locale('id')->translatedFormat('j M Y, H.i') }} WIT
                        @else
                            Belum ada isian bulan ini.
                        @endif
                    </small>
                    <button type="submit" class="btn btn-primary btn-sm" id="tombolSimpanPerilaku"><i class="bi bi-save me-1"></i>Simpan</button>
                </div>
            </form>

            @push('scripts')
                <script>
                    (function() {
                        const form = document.getElementById('formPerilaku');
                        const status = document.getElementById('statusSimpanPerilaku');
                        const galat = document.getElementById('galatPerilaku');
                        const badge = document.getElementById('badgeRatingPerilaku');
                        const WARNA = @json($warnaRating);
                        const URL_SIMPAN = @json($urlSimpan);
                        let pengatur = null;
                        let versi = 0;

                        function tampilkanStatus(html, kelas = 'text-body-secondary') {
                            status.className = 'small ' + kelas;
                            status.innerHTML = html;
                        }

                        function tampilkanGalat(pesan) {
                            galat.textContent = pesan || '';
                            galat.classList.toggle('d-none', !pesan);
                        }

                        function muatan() {
                            const aspek = {};
                            form.querySelectorAll('textarea[name^="aspek["]').forEach(el => {
                                aspek[el.name.slice(6, -1)] = el.value;
                            });

                            return {
                                rating_perilaku: form.querySelector('input[name="rating_perilaku"]:checked')?.value ?? null,
                                aspek
                            };
                        }

                        function perbaruiBadge(data) {
                            if (data.rating_perilaku) {
                                const warna = WARNA[data.rating_perilaku];
                                badge.className = `badge bg-${warna}-subtle text-${warna}-emphasis`;
                                badge.textContent = data.rating_perilaku_label;
                            } else {
                                badge.className = 'badge bg-body-secondary text-body';
                                badge.textContent = 'Rating belum dipilih';
                            }
                        }

                        async function simpan() {
                            clearTimeout(pengatur);
                            const versiIni = ++versi;
                            tampilkanStatus('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…');

                            try {
                                const respons = await fetch(URL_SIMPAN, {
                                    method: 'PUT',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                    },
                                    body: JSON.stringify(muatan())
                                });
                                const hasil = await respons.json().catch(() => ({}));

                                if (versiIni !== versi) {
                                    return;
                                }

                                if (respons.ok) {
                                    tampilkanGalat('');
                                    perbaruiBadge(hasil.data);
                                    const jam = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                                    tampilkanStatus(`<i class="bi bi-check2 me-1"></i>Tersimpan pukul ${jam}`, 'text-success-emphasis');
                                    return;
                                }

                                const pesan = hasil.errors ? Object.values(hasil.errors).flat()[0] : (hasil.message || 'Gagal menyimpan.');
                                tampilkanGalat(pesan);
                                tampilkanStatus('<i class="bi bi-exclamation-circle me-1"></i>Belum tersimpan', 'text-danger-emphasis');
                            } catch (e) {
                                tampilkanStatus('<i class="bi bi-wifi-off me-1"></i>Gagal terhubung, coba simpan lagi', 'text-danger-emphasis');
                            }
                        }

                        function jadwalkanSimpan() {
                            clearTimeout(pengatur);
                            tampilkanStatus('Perubahan belum tersimpan…');
                            pengatur = setTimeout(simpan, 1500);
                        }

                        form.querySelectorAll('textarea').forEach(el => el.addEventListener('input', jadwalkanSimpan));
                        form.querySelectorAll('input[name="rating_perilaku"]').forEach(el => el.addEventListener('change', simpan));
                        form.addEventListener('submit', e => {
                            e.preventDefault();
                            simpan();
                        });
                    })();
                </script>
            @endpush
        @else
            @if ($bisaKelola && ! $bisaDiisi)
                <div class="alert alert-info small">Umpan balik bulan ini baru bisa diisi saat bulannya berjalan.</div>
            @endif

            @php $adaIsian = collect($data['aspek'])->pluck('umpan_balik')->filter()->isNotEmpty(); @endphp
            @if ($adaIsian)
                <dl class="row mb-0 small">
                    @foreach ($data['aspek'] as $baris)
                        @continue(blank($baris['umpan_balik']))
                        <dt class="col-md-3">{{ $baris['label'] }}</dt>
                        <dd class="col-md-9">{{ $baris['umpan_balik'] }}</dd>
                    @endforeach
                </dl>
            @else
                <p class="text-body-secondary small mb-0">Belum ada umpan balik perilaku untuk bulan ini.</p>
            @endif

            @if ($data['penilai'])
                <div class="small text-body-secondary mt-2">Diisi oleh {{ $data['penilai']['nama'] }}</div>
            @endif
        @endif
    </div>
</div>

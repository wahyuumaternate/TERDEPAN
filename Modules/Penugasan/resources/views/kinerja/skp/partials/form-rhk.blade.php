{{--
    Form tambah/ubah RHK beserta indikatornya.
    Parameter: $action (url), $method ('POST'|'PUT'), $formId (unik per form), $rhk (Rhk|null).
    Nilai lama (old()) hanya dipakai oleh form yang terakhir dikirim, ditandai input `_form`.
--}}
@php
    $pakaiOld = old('_form') === $formId;
    $indikatorAwal = $pakaiOld
        ? old('indikator', [])
        : ($rhk?->indikator->map->only(['aspek', 'teks_indikator', 'target'])->all() ?? []);
    if ($indikatorAwal === []) {
        $indikatorAwal = [['aspek' => 'kuantitas', 'teks_indikator' => '', 'target' => '']];
    }
    $aspekLabel = ['kuantitas' => 'Kuantitas', 'kualitas' => 'Kualitas', 'waktu' => 'Waktu'];
@endphp

<form method="POST" action="{{ $action }}" class="form-rhk" data-form-id="{{ $formId }}">
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif
    <input type="hidden" name="_form" value="{{ $formId }}">

    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label" for="{{ $formId }}-jenis">Jenis RHK</label>
            @php $jenis = $pakaiOld ? old('jenis') : ($rhk->jenis ?? 'utama'); @endphp
            <select class="form-select" id="{{ $formId }}-jenis" name="jenis" required>
                <option value="utama" @selected($jenis === 'utama')>Utama</option>
                <option value="tambahan" @selected($jenis === 'tambahan')>Tambahan</option>
            </select>
        </div>
        <div class="col-md-9">
            <label class="form-label" for="{{ $formId }}-teks">Teks RHK</label>
            <textarea class="form-control" id="{{ $formId }}-teks" name="teks_rhk" rows="2" required
                placeholder="Salin persis dari e-Kinerja BKN">{{ $pakaiOld ? old('teks_rhk') : $rhk?->teks_rhk }}</textarea>
            <div class="form-text">Salin persis dari e-Kinerja BKN, termasuk tanda baca. Teks ini akan disalin kembali ke e-Kinerja.</div>
        </div>
        <div class="col-12">
            <label class="form-label" for="{{ $formId }}-intervensi">RHK atasan yang diintervensi <span class="text-muted">(opsional)</span></label>
            <textarea class="form-control" id="{{ $formId }}-intervensi" name="rhk_atasan_diintervensi" rows="2">{{ $pakaiOld ? old('rhk_atasan_diintervensi') : $rhk?->rhk_atasan_diintervensi }}</textarea>
        </div>

        <div class="col-12">
            <label class="form-label mb-1">Indikator</label>
            <div class="indikator-list d-flex flex-column gap-2">
                @foreach ($indikatorAwal as $i => $indikator)
                    <div class="indikator-row row g-2 align-items-start">
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" name="indikator[{{ $i }}][aspek]" required aria-label="Aspek">
                                @foreach ($aspekLabel as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected(($indikator['aspek'] ?? '') === $nilai)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <input type="text" class="form-control form-control-sm" name="indikator[{{ $i }}][teks_indikator]"
                                value="{{ $indikator['teks_indikator'] ?? '' }}" placeholder="Indikator" required aria-label="Indikator">
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control form-control-sm" name="indikator[{{ $i }}][target]"
                                value="{{ $indikator['target'] ?? '' }}" placeholder="Target, mis. 12 dokumen" required aria-label="Target">
                        </div>
                        <div class="col-md-1 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-indikator" title="Hapus indikator">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-link px-0 mt-1 btn-tambah-indikator">
                <i class="bi bi-plus-circle me-1"></i>Tambah indikator
            </button>
        </div>
    </div>

    <div class="mt-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="bi bi-save me-1"></i>{{ $method === 'PUT' ? 'Simpan Perubahan' : 'Tambah RHK' }}
        </button>
    </div>
</form>

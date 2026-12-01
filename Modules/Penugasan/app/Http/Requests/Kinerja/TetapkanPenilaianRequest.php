<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Penugasan\Enums\RatingEkspektasi;

/**
 * Penetapan rating hasil kerja (FR-6.5). Kewajiban alasan bila berbeda dari rekomendasi dan
 * keberadaan rating perilaku diperiksa PenilaianPeriodikService::tetapkan() terhadap rekap terbaru.
 */
class TetapkanPenilaianRequest extends FormRequest
{
    use MenemukanPenilaianDariRute;

    public function authorize(): bool
    {
        return $this->bolehMelakukan('tetapkan');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['tahun' => $this->route('tahun'), 'bulan' => $this->route('bulan')]);
    }

    public function rules(): array
    {
        return [
            'tahun' => 'required|integer',
            'bulan' => 'required|integer|between:1,12',
            'rating_hasil_kerja' => ['required', Rule::enum(RatingEkspektasi::class)],
            'alasan_penyesuaian' => 'nullable|string|max:2000',
            'umpan_balik_rhk' => 'nullable|array',
            'umpan_balik_rhk.*' => 'nullable|string|max:2000',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isEmpty()
                && (int) $this->input('tahun') * 12 + (int) $this->input('bulan') > now()->year * 12 + now()->month) {
                $validator->errors()->add('bulan', 'Penilaian bulan yang akan datang belum dapat ditetapkan.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'rating_hasil_kerja.required' => 'Pilih rating hasil kerja.',
            'rating_hasil_kerja.enum' => 'Rating hasil kerja tidak dikenal.',
            'alasan_penyesuaian.max' => 'Alasan maksimal 2000 karakter.',
            'umpan_balik_rhk.*.max' => 'Umpan balik per RHK maksimal 2000 karakter.',
        ];
    }
}

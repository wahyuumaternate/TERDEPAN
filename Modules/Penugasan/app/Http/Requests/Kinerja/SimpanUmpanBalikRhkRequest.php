<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-6.4: `umpan_balik_rhk` di-key dengan id RHK; kepemilikan RHK diperiksa di service.
 */
class SimpanUmpanBalikRhkRequest extends FormRequest
{
    use MenemukanPenilaianDariRute;

    public function authorize(): bool
    {
        return $this->bolehMelakukan('simpanUmpanBalikRhk');
    }

    public function rules(): array
    {
        return [
            'umpan_balik_rhk' => 'required|array',
            'umpan_balik_rhk.*' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'umpan_balik_rhk.required' => 'Umpan balik RHK wajib dikirim.',
            'umpan_balik_rhk.*.max' => 'Umpan balik per RHK maksimal 2000 karakter.',
        ];
    }
}

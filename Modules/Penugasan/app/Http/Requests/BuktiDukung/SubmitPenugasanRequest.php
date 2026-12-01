<?php

namespace Modules\Penugasan\Http\Requests\BuktiDukung;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-3.4: format capaian kuantitas. Kewajiban mengisinya bila tugas punya target dicek di
 * PenugasanActionService::submit() setelah otorisasi, agar non-pemilik tetap mendapat 403.
 */
class SubmitPenugasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'capaian_kuantitas' => 'nullable|numeric|min:0|max:99999999',
        ];
    }

    public function messages(): array
    {
        return [
            'capaian_kuantitas.numeric' => 'Capaian kuantitas harus berupa angka.',
            'capaian_kuantitas.min' => 'Capaian kuantitas tidak boleh negatif.',
        ];
    }
}

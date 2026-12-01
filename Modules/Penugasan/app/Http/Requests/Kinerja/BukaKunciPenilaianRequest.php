<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-10: pembukaan kunci oleh Admin wajib beralasan (tercatat di jejak audit).
 */
class BukaKunciPenilaianRequest extends FormRequest
{
    use MenemukanPenilaianDariRute;

    public function authorize(): bool
    {
        return $this->bolehMelakukan('bukaKunci');
    }

    public function rules(): array
    {
        return [
            'alasan' => 'required|string|min:5|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan membuka kunci wajib diisi.',
            'alasan.min' => 'Alasan terlalu singkat.',
        ];
    }
}

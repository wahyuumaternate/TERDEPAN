<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

class RencanaAksiPenerimaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahun' => 'required|integer|between:2020,2100',
            'bulan' => 'required|integer|between:1,12',
        ];
    }

    public function messages(): array
    {
        return [
            'tahun.required' => 'Tahun wajib diisi.',
            'bulan.required' => 'Bulan wajib diisi.',
        ];
    }
}

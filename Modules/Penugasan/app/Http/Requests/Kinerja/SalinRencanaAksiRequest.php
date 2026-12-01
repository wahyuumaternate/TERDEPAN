<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

class SalinRencanaAksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bulan' => 'required|integer|between:1,12',
        ];
    }

    public function messages(): array
    {
        return [
            'bulan.required' => 'Bulan tujuan wajib dipilih.',
        ];
    }
}

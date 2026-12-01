<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

class StoreSkpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahun' => 'required|integer|between:2020,2100',
            'periode_mulai' => 'nullable|date',
            'periode_selesai' => 'nullable|date|after_or_equal:periode_mulai',
        ];
    }

    public function messages(): array
    {
        return [
            'tahun.required' => 'Tahun SKP wajib diisi.',
            'tahun.between' => 'Tahun SKP tidak valid.',
            'periode_selesai.after_or_equal' => 'Akhir periode tidak boleh sebelum awal periode.',
        ];
    }
}

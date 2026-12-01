<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSkpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periode_mulai' => 'required|date',
            'periode_selesai' => 'required|date|after_or_equal:periode_mulai',
        ];
    }

    public function messages(): array
    {
        return [
            'periode_mulai.required' => 'Awal periode wajib diisi.',
            'periode_selesai.required' => 'Akhir periode wajib diisi.',
            'periode_selesai.after_or_equal' => 'Akhir periode tidak boleh sebelum awal periode.',
        ];
    }
}

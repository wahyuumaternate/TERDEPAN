<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Enums\AspekBerakhlak;

/**
 * `ekspektasi` di-key dengan nilai AspekBerakhlak; nilai kosong menghapus ekspektasi aspek itu.
 */
class SimpanEkspektasiPerilakuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ekspektasi' => 'required|array:'.implode(',', AspekBerakhlak::values()),
            'ekspektasi.*' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'ekspektasi.required' => 'Ekspektasi perilaku wajib dikirim.',
            'ekspektasi.array' => 'Aspek perilaku tidak dikenal.',
            'ekspektasi.*.max' => 'Ekspektasi maksimal 2000 karakter.',
        ];
    }
}

<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Models\RealisasiTeks;

/**
 * FR-7.3: suntingan kalimat realisasi. Otorisasi sebelum validasi agar orang lain mendapat 403.
 */
class SimpanRealisasiTeksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sunting', [RealisasiTeks::class, $this->route('rencanaAksi')]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['teks_realisasi' => trim((string) $this->input('teks_realisasi'))]);
    }

    public function rules(): array
    {
        return [
            'teks_realisasi' => 'required|string|max:5000',
        ];
    }

    public function messages(): array
    {
        return [
            'teks_realisasi.required' => 'Kalimat realisasi tidak boleh kosong. Gunakan "Kembalikan ke otomatis" untuk memakai kalimat sistem.',
            'teks_realisasi.max' => 'Kalimat realisasi maksimal 5000 karakter.',
        ];
    }
}

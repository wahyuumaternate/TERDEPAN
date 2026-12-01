<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

class PeriksaSkpRequest extends FormRequest
{
    public const HASIL_SESUAI = 'sesuai';

    public const HASIL_DRAF = 'draf';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hasil' => 'required|in:'.self::HASIL_SESUAI.','.self::HASIL_DRAF,
            'catatan' => 'required_if:hasil,'.self::HASIL_DRAF.'|nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'hasil.required' => 'Hasil pemeriksaan wajib dipilih.',
            'hasil.in' => 'Hasil pemeriksaan tidak dikenal.',
            'catatan.required_if' => 'Catatan wajib diisi saat mengembalikan SKP ke draf.',
        ];
    }
}

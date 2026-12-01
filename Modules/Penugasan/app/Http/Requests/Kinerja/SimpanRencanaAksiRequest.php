<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Menambah (POST, wajib `bulan`) atau mengubah (PUT, bulan tidak boleh diubah) rencana aksi.
 */
class SimpanRencanaAksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bulan' => $this->isMethod('post') ? 'required|integer|between:1,12' : 'prohibited',
            'uraian' => 'required|string|max:2000',
            'target_kuantitas' => 'nullable|numeric|min:0|max:99999999',
            'satuan' => 'nullable|required_with:target_kuantitas|string|max:30',
        ];
    }

    public function messages(): array
    {
        return [
            'bulan.required' => 'Bulan rencana aksi wajib dipilih.',
            'bulan.between' => 'Bulan harus antara 1 dan 12.',
            'bulan.prohibited' => 'Bulan rencana aksi tidak dapat diubah; hapus lalu buat di bulan yang benar.',
            'uraian.required' => 'Uraian rencana aksi wajib diisi.',
            'target_kuantitas.numeric' => 'Target kuantitas harus berupa angka.',
            'satuan.required_with' => 'Satuan wajib diisi bila ada target kuantitas.',
        ];
    }
}

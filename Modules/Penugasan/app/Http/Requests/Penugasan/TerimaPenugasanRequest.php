<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-2.3: penerima memilih rencana aksi saat menerima bila pemberi tugas belum memilihnya.
 * Wajib/tidaknya diputuskan di PenugasanActionService::terima().
 */
class TerimaPenugasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rencana_aksi_id' => 'nullable|uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'rencana_aksi_id.uuid' => 'Rencana aksi tidak valid.',
        ];
    }
}

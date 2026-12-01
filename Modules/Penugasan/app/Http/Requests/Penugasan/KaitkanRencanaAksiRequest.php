<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-2.6 / plan E2 §3.4: penerima mengaitkan (atau memilih ulang) rencana aksinya sendiri,
 * misalnya anggota grup kolektif atau setelah deadline pindah bulan.
 */
class KaitkanRencanaAksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rencana_aksi_id' => 'present|nullable|uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'rencana_aksi_id.present' => 'Rencana aksi wajib dikirim (boleh kosong untuk melepas kaitan).',
            'rencana_aksi_id.uuid' => 'Rencana aksi tidak valid.',
        ];
    }
}

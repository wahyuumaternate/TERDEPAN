<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;

class UpdatePenugasanRequest extends FormRequest
{
    use NormalisasiInputDeadline;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalisasiDeadline('tanggal_selesai', 'jam_selesai');
    }

    public function rules(): array
    {
        return [
            'nama_tugas' => 'sometimes|string|max:255',
            'deskripsi' => 'sometimes|string',
            'alasan_penugasan' => 'nullable|string',
            'tanggal_mulai' => 'sometimes|date_format:Y-m-d',
            'tanggal_selesai' => 'sometimes|date_format:Y-m-d H:i:s|after_or_equal:tanggal_mulai',
            'target_value' => 'nullable|numeric|min:0',
            'satuan' => 'nullable|string|max:30',
            'rencana_aksi_id' => 'sometimes|nullable|uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'rencana_aksi_id.uuid' => 'Rencana aksi tidak valid.',
            ...$this->pesanDeadline('tanggal_selesai'),
        ];
    }
}

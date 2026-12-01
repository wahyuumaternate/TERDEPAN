<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;

/**
 * FR-2.7: atasan boleh mengubah tanggal, deadline, dan kaitan rencana aksi saat menyetujui.
 */
class ApproveMandiriRequest extends FormRequest
{
    use NormalisasiInputDeadline;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalisasiDeadline('deadline_terbaru', 'jam_deadline');
    }

    public function rules(): array
    {
        return [
            'tanggal_mulai' => 'sometimes|date_format:Y-m-d',
            'deadline_terbaru' => 'sometimes|date_format:Y-m-d H:i:s',
            'rencana_aksi_id' => 'sometimes|nullable|uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'rencana_aksi_id.uuid' => 'Rencana aksi tidak valid.',
            ...$this->pesanDeadline('deadline_terbaru'),
        ];
    }
}

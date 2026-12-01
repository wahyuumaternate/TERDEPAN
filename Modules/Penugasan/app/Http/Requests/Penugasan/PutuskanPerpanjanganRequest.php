<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;

/**
 * Dipakai rute setujui dan tolak perpanjangan; `deadline_disetujui` wajib hanya saat menyetujui.
 */
class PutuskanPerpanjanganRequest extends FormRequest
{
    use NormalisasiInputDeadline;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalisasiDeadline('deadline_disetujui', 'jam_disetujui');
    }

    public function menyetujui(): bool
    {
        return $this->routeIs('*perpanjangan-waktu.setujui');
    }

    public function rules(): array
    {
        return [
            'deadline_disetujui' => $this->menyetujui() ? 'required|date_format:Y-m-d H:i:s' : 'prohibited',
            'catatan_atasan' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'deadline_disetujui.prohibited' => 'Deadline tidak perlu dikirim saat menolak perpanjangan.',
            ...$this->pesanDeadline('deadline_disetujui', 'Deadline yang disetujui'),
        ];
    }
}

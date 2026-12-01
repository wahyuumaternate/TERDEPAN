<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;
use Modules\Penugasan\Services\NormalisasiDeadline;

/**
 * Deadline revisi mengikuti BR-2a (tanggal + jam opsional) dan harus di masa depan.
 */
class RevisiPenugasanRequest extends FormRequest
{
    use NormalisasiInputDeadline;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalisasiDeadline('deadline_baru', 'jam_baru');
    }

    public function rules(): array
    {
        return [
            'catatan_revisi' => 'required|string',
            'deadline_baru' => 'required|date_format:Y-m-d H:i:s|after:'.now()->format(NormalisasiDeadline::FORMAT),
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_revisi.required' => 'Catatan revisi wajib diisi.',
            ...$this->pesanDeadline('deadline_baru', 'Deadline revisi'),
            'deadline_baru.after' => 'Deadline revisi harus setelah waktu sekarang.',
        ];
    }
}

<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\NormalisasiDeadline;

class AjukanPerpanjanganRequest extends FormRequest
{
    use NormalisasiInputDeadline;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalisasiDeadline('deadline_diminta', 'jam_diminta');
    }

    public function rules(): array
    {
        $deadlineSaatIni = $this->penugasan()?->deadline_terbaru ?? $this->penugasan()?->tanggal_selesai;

        return [
            'deadline_diminta' => array_filter([
                'required',
                'date_format:Y-m-d H:i:s',
                $deadlineSaatIni ? 'after:'.$deadlineSaatIni->format(NormalisasiDeadline::FORMAT) : null,
            ]),
            'alasan_pengajuan' => 'required|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'alasan_pengajuan.required' => 'Alasan pengajuan wajib diisi.',
            ...$this->pesanDeadline('deadline_diminta', 'Deadline yang diminta'),
        ];
    }

    private function penugasan(): ?Penugasan
    {
        return Penugasan::find($this->route('id'));
    }
}

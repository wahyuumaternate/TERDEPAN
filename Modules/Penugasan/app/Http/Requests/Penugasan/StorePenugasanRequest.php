<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\AturanLampiran;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;
use Modules\Penugasan\Models\Penugasan;

/**
 * FR-2.1: penugasan tanpa bobot dan prioritas. `prioritas`/`bobot_persen` yang masih
 * dikirim klien lama diabaikan.
 */
class StorePenugasanRequest extends FormRequest
{
    use AturanLampiran, NormalisasiInputDeadline;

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
            'pegawai_id' => 'required|integer|exists:users,id',
            'atasan_id' => 'nullable|integer|exists:users,id',
            'jenis' => 'required|in:'.implode(',', Penugasan::JENISES),
            'rencana_aksi_id' => 'nullable|uuid',
            'nama_tugas' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'alasan_penugasan' => 'nullable|string',
            'tanggal_mulai' => 'required|date_format:Y-m-d',
            'tanggal_selesai' => 'required|date_format:Y-m-d H:i:s|after_or_equal:tanggal_mulai',
            'target_value' => 'nullable|numeric|min:0',
            'satuan' => 'nullable|string|max:30',
            'lampiran' => 'nullable|array|max:10',
            ...$this->aturanLampiran('lampiran.*.'),
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai_id.required' => 'Penerima tugas wajib dipilih.',
            'jenis.required' => 'Jenis tugas wajib dipilih.',
            'nama_tugas.required' => 'Nama tugas wajib diisi.',
            'deskripsi.required' => 'Uraian tugas wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'rencana_aksi_id.uuid' => 'Rencana aksi tidak valid.',
            ...$this->pesanDeadline('tanggal_selesai'),
            ...$this->pesanLampiran('lampiran.*.'),
        ];
    }
}

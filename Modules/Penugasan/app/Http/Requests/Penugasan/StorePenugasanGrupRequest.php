<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\AturanLampiran;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;
use Modules\Penugasan\Models\Penugasan;

/**
 * Penugasan grup (FR-2.6): `rencana_aksi_ids` opsional, map `pegawai_id => rencana_aksi_id`,
 * karena setiap anggota mengaitkan ke rencana aksinya masing-masing.
 */
class StorePenugasanGrupRequest extends FormRequest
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
            'pegawai_ids' => 'required|array|min:2',
            'pegawai_ids.*' => 'required|integer|exists:users,id|distinct',
            'mode_grup' => 'required|in:'.implode(',', Penugasan::MODE_GRUPS),
            'koordinator_id' => 'required_if:mode_grup,'.Penugasan::MODE_GRUP_KOLEKTIF.'|nullable|integer',
            'jenis' => 'required|in:'.implode(',', Penugasan::JENISES),
            'rencana_aksi_ids' => 'nullable|array',
            'rencana_aksi_ids.*' => 'nullable|uuid',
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
            'pegawai_ids.required' => 'Pilih minimal dua pegawai.',
            'pegawai_ids.min' => 'Pilih minimal dua pegawai.',
            'mode_grup.required' => 'Mode grup wajib dipilih.',
            'koordinator_id.required_if' => 'Koordinator wajib dipilih untuk mode kolektif.',
            'jenis.required' => 'Jenis tugas wajib dipilih.',
            'nama_tugas.required' => 'Nama tugas wajib diisi.',
            'deskripsi.required' => 'Uraian tugas wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'rencana_aksi_ids.*.uuid' => 'Rencana aksi tidak valid.',
            ...$this->pesanDeadline('tanggal_selesai'),
            ...$this->pesanLampiran('lampiran.*.'),
        ];
    }
}

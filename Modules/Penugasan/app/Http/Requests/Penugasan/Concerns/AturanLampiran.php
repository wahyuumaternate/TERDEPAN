<?php

namespace Modules\Penugasan\Http\Requests\Penugasan\Concerns;

use Modules\Penugasan\Models\PenugasanLampiran;

/**
 * Aturan lampiran referensi (FR-2.10) untuk satu lampiran pada prefix tertentu
 * (`` untuk satu lampiran, `lampiran.*.` untuk daftar lampiran saat membuat tugas).
 */
trait AturanLampiran
{
    /**
     * @return array<string, mixed>
     */
    protected function aturanLampiran(string $prefix = ''): array
    {
        return [
            "{$prefix}jenis" => 'required|in:'.implode(',', PenugasanLampiran::JENISES),
            "{$prefix}judul" => 'nullable|string|max:255|required_if:'.$prefix.'jenis,'.PenugasanLampiran::JENIS_LINK,
            "{$prefix}url" => 'nullable|url:http,https|max:2048|required_if:'.$prefix.'jenis,'.PenugasanLampiran::JENIS_LINK,
            "{$prefix}td_file_id" => 'nullable|uuid|exists:td_files,id|required_if:'.$prefix.'jenis,'.PenugasanLampiran::JENIS_BERKAS,
            "{$prefix}td_folder_id" => 'nullable|uuid|exists:td_folders,id|required_if:'.$prefix.'jenis,'.PenugasanLampiran::JENIS_FOLDER,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function pesanLampiran(string $prefix = ''): array
    {
        return [
            "{$prefix}jenis.required" => 'Jenis lampiran wajib dipilih.',
            "{$prefix}jenis.in" => 'Jenis lampiran harus berkas, folder, atau link.',
            "{$prefix}judul.required_if" => 'Judul link wajib diisi.',
            "{$prefix}url.required_if" => 'Alamat link wajib diisi.',
            "{$prefix}url.url" => 'Alamat link harus diawali http:// atau https://.',
            "{$prefix}td_file_id.required_if" => 'Pilih berkas Terminal Data.',
            "{$prefix}td_file_id.exists" => 'Berkas Terminal Data tidak ditemukan.',
            "{$prefix}td_folder_id.required_if" => 'Pilih folder Terminal Data.',
            "{$prefix}td_folder_id.exists" => 'Folder Terminal Data tidak ditemukan.',
        ];
    }
}
